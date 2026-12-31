import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../layanan/api.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/penilaian.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';

/// Nomor antrean dan status pesanan. Memeriksa perubahan setiap 6 detik.
class HalamanDetail extends StatelessWidget {
  final int id;

  const HalamanDetail({super.key, required this.id});

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('Pesanan saya')),
        body: Pemuat<Pesanan>(
          ambil: () => Api.pesanan(id),
          setiap: const Duration(seconds: 6),
          buat: (context, p, muatUlang) => IsiHalaman(
            lebar: 600,
            children: [
              _Papan(p),
              const SizedBox(height: 16),
              if (p.status != 'batal') ...[_Tahap(p.status), const SizedBox(height: 16)],
              if (p.labelPengembalian != null) ...[
                Kotak(child: SizedBox(width: double.infinity, child: Text(p.labelPengembalian!, style: tebal))),
                const SizedBox(height: 16),
              ],
              if (p.perluBayar) ...[_BayarQris(pesanan: p, selesai: muatUlang), const SizedBox(height: 16)],
              if (p.bisaDiulas) ...[_BeriUlasan(id: p.id, selesai: muatUlang), const SizedBox(height: 16)],
              if (p.bintang != null) ...[
                Kotak(
                  child: Row(
                    children: [const Expanded(child: Text('Penilaianmu', style: tebal)), Bintang(p.bintang!)],
                  ),
                ),
                const SizedBox(height: 16),
              ],
              Kotak(child: RincianPesanan(p)),
              const SizedBox(height: 16),
              _Linimasa(p.linimasa),
              if (p.catatan != null) ...[
                const SizedBox(height: 8),
                Kotak(child: SizedBox(width: double.infinity, child: Text('Catatan: ${p.catatan}'))),
              ],
              if (p.bisaBatal)
                TextButton(
                  style: TextButton.styleFrom(foregroundColor: Warna.merah),
                  onPressed: () async {
                    if (!await tanya(context, 'Batalkan pesanan ${p.antrean}?', 'Batalkan pesanan')) return;
                    if (!context.mounted) return;
                    await jalankan(context, () => Api.batalkan(p.id));
                    await muatUlang();
                  },
                  child: const Text('Batalkan pesanan'),
                ),
            ],
          ),
        ),
      );
}

class _Papan extends StatelessWidget {
  final Pesanan p;

  const _Papan(this.p);

  String get _keterangan => switch (p.status) {
        'menunggu' when p.perluBayar => 'Bayar dulu supaya pesanan disiapkan',
        'menunggu' => p.diDepan > 0 ? '${p.diDepan} pesanan di depanmu' : 'Giliranmu berikutnya',
        'diproses' => 'Pesananmu sedang disiapkan',
        'siap' => 'Siap! Ambil di kantin sekarang',
        'selesai' => 'Sudah diambil',
        _ => p.alasan ?? 'Pesanan dibatalkan',
      };

  @override
  Widget build(BuildContext context) {
    final warna = warnaTeksPapan(p);
    final gaya = TextStyle(color: warna, fontWeight: FontWeight.w700, fontSize: 16);
    final berjalan = p.masihJalan && p.status != 'siap';
    return ClipRRect(
      borderRadius: BorderRadius.circular(20),
      child: Songket(
        warna: warnaPapan(p),
        garisEmas: berjalan,
        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 26),
        child: Column(
        children: [
            Text('Nomor antreanmu', style: gaya.copyWith(color: berjalan ? Colors.white : warna)),
          FittedBox(
            child: Text(
              p.antrean,
              style: angkaBesar.copyWith(fontSize: 96, letterSpacing: -3, color: warna),
            ),
          ),
            Text(
              _keterangan,
              style: gaya.copyWith(color: berjalan ? Colors.white : warna),
              textAlign: TextAlign.center,
            ),
            if (p.perkiraanSiap != null)
              Text('Perkiraan siap pukul ${p.perkiraanSiap}', style: const TextStyle(color: Colors.white)),
          ],
        ),
      ),
    );
  }
}

/// Riwayat waktu tiap tahap pesanan.
class _Linimasa extends StatelessWidget {
  final List<({String nama, String? jam})> tahap;

  const _Linimasa(this.tahap);

  @override
  Widget build(BuildContext context) => Kotak(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('Perjalanan pesanan', style: judul),
            const SizedBox(height: 10),
            for (final t in tahap)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 7),
                child: Row(
                  children: [
                    Icon(
                      t.jam == null ? Icons.radio_button_unchecked : Icons.check_circle,
                      size: 21,
                      color: t.jam == null ? Warna.bingkai : Warna.emas,
                    ),
                    const SizedBox(width: 12),
                    Expanded(child: Text(t.nama, style: t.jam == null ? redup : tebal)),
                    Text(t.jam ?? '', style: tebal),
                  ],
                ),
              ),
          ],
        ),
      );
}

class _BeriUlasan extends StatefulWidget {
  final int id;
  final Future<void> Function() selesai;

  const _BeriUlasan({required this.id, required this.selesai});

  @override
  State<_BeriUlasan> createState() => _BeriUlasanState();
}

class _BeriUlasanState extends State<_BeriUlasan> {
  final _komentar = TextEditingController();
  int _bintang = 0;
  bool _sibuk = false;

  @override
  void dispose() {
    _komentar.dispose();
    super.dispose();
  }

  Future<void> _kirim() async {
    setState(() => _sibuk = true);
    await jalankan(context, () => Api.ulas(widget.id, _bintang, _komentar.text.trim()));
    await widget.selesai();
    if (mounted) setState(() => _sibuk = false);
  }

  @override
  Widget build(BuildContext context) => Kotak(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('Bagaimana pesananmu?', style: judul),
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                for (var i = 1; i <= 5; i++)
                  IconButton(
                    onPressed: () => setState(() => _bintang = i),
                    tooltip: '$i bintang',
                    iconSize: 40,
                    icon: Icon(Icons.star_rounded, color: i <= _bintang ? Warna.emas : Warna.mati),
                  ),
              ],
            ),
            TextField(
              controller: _komentar,
              maxLength: 300,
              minLines: 2,
              maxLines: 4,
              decoration: const InputDecoration(labelText: 'Ceritakan sedikit (boleh kosong)'),
            ),
            const SizedBox(height: 8),
            FilledButton(
              style: gayaEmas,
              onPressed: _bintang == 0 || _sibuk ? null : _kirim,
              child: Text(_sibuk ? 'Mengirim' : 'Kirim penilaian'),
            ),
          ],
        ),
      );
}

class _Tahap extends StatelessWidget {
  final String status;

  const _Tahap(this.status);

  static const _urutan = {'menunggu': 'Menunggu', 'diproses': 'Disiapkan', 'siap': 'Siap diambil', 'selesai': 'Selesai'};

  @override
  Widget build(BuildContext context) {
    final kini = _urutan.keys.toList().indexOf(status);
    final label = _urutan.values.toList();
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        for (var i = 0; i < label.length; i++)
          Expanded(
            child: Padding(
              padding: EdgeInsets.only(left: i == 0 ? 0 : 6),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(height: 5, color: i <= kini ? Warna.emas : Warna.garis),
                  const SizedBox(height: 6),
                  Text(
                    label[i],
                    style: TextStyle(
                      fontSize: 13,
                      color: i <= kini ? Warna.tinta : Warna.redup,
                      fontWeight: i == kini ? FontWeight.w700 : FontWeight.w400,
                    ),
                  ),
                ],
              ),
            ),
          ),
      ],
    );
  }
}

class _BayarQris extends StatefulWidget {
  final Pesanan pesanan;
  final Future<void> Function() selesai;

  const _BayarQris({required this.pesanan, required this.selesai});

  @override
  State<_BayarQris> createState() => _BayarQrisState();
}

class _BayarQrisState extends State<_BayarQris> {
  bool _sibuk = false;

  Future<void> _pilihBukti() async {
    if (_sibuk) return;
    setState(() => _sibuk = true);
    try {
      // Gambar dikecilkan supaya cepat terkirim lewat jaringan kampus.
      final gambar = await ImagePicker().pickImage(source: ImageSource.gallery, maxWidth: 1600, imageQuality: 85);
      if (gambar == null || !mounted) return;
      await jalankan(context, () => Api.kirimBukti(widget.pesanan.id, gambar.path));
      await widget.selesai();
    } finally {
      if (mounted) setState(() => _sibuk = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final p = widget.pesanan;
    final qris = p.qris;
    return Kotak(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text('Bayar ${rupiah(p.total)}', style: judul),
          if (p.alasan != null)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text(p.alasan!, style: const TextStyle(color: Warna.merah, fontWeight: FontWeight.w700)),
            ),
          const SizedBox(height: 12),
          if (qris != null)
            Center(
              child: Image.network(
                qris,
                width: 270,
                semanticLabel: 'Kode QRIS ${p.kios.nama}',
                errorBuilder: (_, __, ___) => const Text('Gambar QRIS belum bisa dimuat.'),
              ),
            ),
          const SizedBox(height: 12),
          if (qris == null)
            const Text('Kode QRIS sedang dibuat. Tunggu beberapa detik.')
          else if (p.otomatis)
            const Text('Pindai dari aplikasi bank atau dompet digital. Halaman ini berubah sendiri setelah pembayaran masuk.')
          else ...[
            const Text('Pindai kode ini dari aplikasi bank atau dompet digital, lalu kirim tangkapan layar buktinya.'),
            const SizedBox(height: 14),
            FilledButton(
              onPressed: _sibuk ? null : _pilihBukti,
              child: Text(_sibuk ? 'Mengirim' : 'Pilih dan kirim bukti bayar'),
            ),
          ],
        ],
      ),
    );
  }
}
