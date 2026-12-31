import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';
import 'pengembalian.dart';

/// Pesanan masuk untuk penjual. Memeriksa pesanan baru setiap 6 detik.
class HalamanAntrean extends StatelessWidget {
  const HalamanAntrean({super.key});

  @override
  Widget build(BuildContext context) => Pemuat<({Kios kios, List<Pesanan> pesanan, int perluDikembalikan})>(
        ambil: Api.antrean,
        setiap: const Duration(seconds: 6),
        buat: (context, data, muatUlang) => IsiHalaman(
          children: [
            Text('Pesanan masuk', style: judulBesar),
            const SizedBox(height: 8),
            Kotak(
              padding: EdgeInsets.zero,
              child: SwitchListTile(
                title: Text(data.kios.keteranganBuka, style: tebal),
                subtitle: Text(data.kios.buka ? 'Mahasiswa bisa memesan' : 'Pesanan baru tidak masuk'),
                value: data.kios.sakelar,
                onChanged: (buka) async {
                  await jalankan(context, () => Api.bukaKios(buka));
                  await muatUlang();
                },
              ),
            ),
            const SizedBox(height: 16),
            if (data.perluDikembalikan > 0) ...[
              OutlinedButton(
                onPressed: () async {
                  await Navigator.push(
                    context,
                    MaterialPageRoute<void>(builder: (_) => const HalamanPengembalian()),
                  );
                  await muatUlang();
                },
                child: Text('Uang perlu dikembalikan (${data.perluDikembalikan})'),
              ),
              const SizedBox(height: 16),
            ],
            if (data.pesanan.isEmpty)
              const Kosong(
                judulTeks: 'Belum ada pesanan masuk',
                keterangan: 'Halaman ini memuat pesanan baru dengan sendirinya.',
              ),
            Kisi(
              minimal: 330,
              children: [
                for (final p in data.pesanan)
                  _KartuPesanan(key: ValueKey(p.id), pesanan: p, muatUlang: muatUlang),
              ],
            ),
          ],
        ),
      );
}

class _KartuPesanan extends StatefulWidget {
  final Pesanan pesanan;
  final Future<void> Function() muatUlang;

  const _KartuPesanan({super.key, required this.pesanan, required this.muatUlang});

  @override
  State<_KartuPesanan> createState() => _KartuPesananState();
}

class _KartuPesananState extends State<_KartuPesanan> {
  bool _sibuk = false;

  Future<void> _aksi(String aksi) async {
    if (_sibuk) return;
    setState(() => _sibuk = true);
    await jalankan(context, () => Api.aksiPesanan(widget.pesanan.id, aksi));
    await widget.muatUlang();
    if (mounted) setState(() => _sibuk = false);
  }

  void _lihatBukti() {
    showDialog<void>(
      context: context,
      builder: (dialog) => Dialog(
        child: InteractiveViewer(
          child: Image.network(
            Api.alamatBukti(widget.pesanan.id),
            headers: Api.kepala,
            errorBuilder: (_, __, ___) => const Padding(
              padding: EdgeInsets.all(24),
              child: Text('Bukti bayar belum bisa dimuat.'),
            ),
          ),
        ),
      ),
    );
  }

  Widget _tombol(String teks, String aksi) => Padding(
        padding: const EdgeInsets.only(top: 8),
        child: FilledButton(onPressed: _sibuk ? null : () => _aksi(aksi), child: Text(teks)),
      );

  @override
  Widget build(BuildContext context) {
    final p = widget.pesanan;
    final periksa = p.status == 'menunggu' && p.statusBayar == 'diperiksa';
    return Kotak(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              TagAntrean(p),
              const SizedBox(width: 12),
              Expanded(child: Text(p.pembeli ?? '', style: judulKecil)),
              Text(p.labelStatus, style: tebal),
            ],
          ),
          const SizedBox(height: 10),
          RincianPesanan(p),
          if (p.catatan != null)
            Container(
              margin: const EdgeInsets.only(top: 10),
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(color: Warna.emasMuda, borderRadius: BorderRadius.circular(8)),
              child: Text(p.catatan!),
            ),
          if (p.adaBukti) TextButton(onPressed: _lihatBukti, child: const Text('Lihat bukti bayar')),
          if (periksa) ...[
            _tombol('Terima pembayaran', 'terima_bayar'),
            const SizedBox(height: 8),
            OutlinedButton(
              onPressed: _sibuk ? null : () => _aksi('tolak_bayar'),
              child: const Text('Minta kirim ulang bukti'),
            ),
          ],
          if (p.perluBayar)
            const Padding(
              padding: EdgeInsets.only(top: 8),
              child: Text('Menunggu pembeli membayar lewat QRIS.', style: redup),
            ),
          if (p.bisaDimasak) _tombol('Mulai siapkan', 'masak'),
          if (p.status == 'diproses') _tombol('Tandai siap diambil', 'siap'),
          if (p.status == 'siap')
            _tombol(
              p.statusBayar == 'lunas' ? 'Sudah diambil' : 'Sudah dibayar ${rupiah(p.total)} dan diambil',
              'selesai',
            ),
          if (p.bisaTidakDiambil)
            TextButton(
              style: TextButton.styleFrom(foregroundColor: Warna.merah),
              onPressed: _sibuk
                  ? null
                  : () async {
                      final ya = await tanya(
                        context,
                        'Tandai ${p.antrean} tidak diambil? Ini dicatat pada akun pembeli.',
                        'Tidak diambil',
                      );
                      if (ya && mounted) await _aksi('tidak_diambil');
                    },
              child: const Text('Tidak diambil'),
            ),
          if (p.status == 'menunggu')
            TextButton(
              style: TextButton.styleFrom(foregroundColor: Warna.merah),
              onPressed: _sibuk
                  ? null
                  : () async {
                      final ya = await tanya(context, 'Batalkan pesanan ${p.antrean}?', 'Batalkan pesanan');
                      if (ya && mounted) await _aksi('batal');
                    },
              child: const Text('Batalkan pesanan'),
            ),
        ],
      ),
    );
  }
}
