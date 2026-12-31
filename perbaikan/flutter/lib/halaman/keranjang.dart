import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../layanan/keranjang.dart';
import '../layanan/pantau.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/penilaian.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';
import 'baris_menu.dart';
import 'detail.dart';

class HalamanKeranjang extends StatelessWidget {
  final VoidCallback bukaKantin;

  const HalamanKeranjang({super.key, required this.bukaKantin});

  @override
  Widget build(BuildContext context) => ListenableBuilder(
        listenable: Keranjang.saya,
        builder: (context, _) {
          final kios = Keranjang.saya.kios.values.toList();
          return IsiHalaman(
            children: [
              Text('Keranjang', style: judulBesar),
              const SizedBox(height: 16),
              if (kios.isEmpty) ...[
                Kosong(
                  judulTeks: 'Keranjang masih kosong',
                  keterangan: 'Tekan tanda + pada menu yang kamu mau.',
                  tombol: FilledButton(onPressed: bukaKantin, child: const Text('Lihat menu')),
                ),
                const SizedBox(height: 24),
                const _Saran(),
              ],
              for (final k in kios) _PesananKios(key: ValueKey(k.id), kios: k),
            ],
          );
        },
      );
}

/// Menu terlaris untuk mengisi keranjang yang kosong. Kalau gagal dimuat, bagian ini tidak tampil.
class _Saran extends StatefulWidget {
  const _Saran();

  @override
  State<_Saran> createState() => _SaranState();
}

class _SaranState extends State<_Saran> {
  Kios? _kios;

  @override
  void initState() {
    super.initState();
    _muat();
  }

  Future<void> _muat() async {
    try {
      final kios = await Api.kios();
      Keranjang.saya.segarkan(kios);
      if (mounted) setState(() => _kios = kios.firstOrNull);
    } on GalatApi {
      // Tombol "Lihat menu" tetap tersedia.
    }
  }

  @override
  Widget build(BuildContext context) {
    final k = _kios;
    if (k == null || !k.buka) return const SizedBox.shrink();
    final laris = k.menu.where((m) => m.tersedia).toList()..sort((a, b) => b.terjual.compareTo(a.terjual));
    if (laris.isEmpty) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text('Yang paling sering dipesan', style: judul),
        const SizedBox(height: 10),
        Kisi(
          minimal: 340,
          jarak: 8,
          children: [for (final m in laris.take(4)) BarisMenu(kios: k, menu: m)],
        ),
      ],
    );
  }
}

class _PesananKios extends StatefulWidget {
  final Kios kios;

  const _PesananKios({super.key, required this.kios});

  @override
  State<_PesananKios> createState() => _PesananKiosState();
}

class _PesananKiosState extends State<_PesananKios> {
  final _catatan = TextEditingController();
  String _metode = 'tunai';
  int? _promo;
  bool _sibuk = false;

  @override
  void dispose() {
    _catatan.dispose();
    super.dispose();
  }

  Future<void> _kirim() async {
    if (_sibuk) return;
    FocusManager.instance.primaryFocus?.unfocus();
    setState(() => _sibuk = true);
    final navigator = Navigator.of(context);
    final idKios = widget.kios.id;
    Pesanan? pesanan;
    await jalankan(context, () async {
      pesanan = await Api.pesan(
        idKios: idKios,
        isi: Keranjang.saya.isi(idKios),
        metode: _metode,
        catatan: _catatan.text.trim(),
        promo: _promoTerpakai(widget.kios)?.id,
      );
    });
    if (mounted) setState(() => _sibuk = false);
    final baru = pesanan;
    if (baru == null) return;
    Pantau.mulai();
    navigator.push(MaterialPageRoute<void>(builder: (_) => HalamanDetail(id: baru.id)));
    Keranjang.saya.hapusKios(idKios);
  }

  @override
  Widget build(BuildContext context) {
    final k = widget.kios;
    final keranjang = Keranjang.saya;
    final baris = keranjang.baris(k);
    final masalah = baris.map((b) => b.masalah).whereType<String>().firstOrNull;
    return Padding(
      padding: const EdgeInsets.only(bottom: 28),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Kisi(
            minimal: 380,
            children: [
              Kotak(
                child: Column(
                  children: [
                    for (final b in baris)
                      Padding(
                        padding: const EdgeInsets.symmetric(vertical: 6),
                        child: Row(
                          children: [
                            GambarMenu(menu: b.menu),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(b.menu.nama, style: judulKecil),
                                  if (b.opsi.isNotEmpty) Text(b.opsi, style: redup),
                                  Text(rupiah(b.subtotal), style: harga),
                                  if (b.masalah != null)
                                    Text(b.masalah!, style: const TextStyle(color: Warna.merah, fontWeight: FontWeight.w700)),
                                ],
                              ),
                            ),
                            PengaturJumlah(
                              jumlah: b.jumlah,
                              nama: b.menu.nama,
                              ubah: (n) => keranjang.atur(k, b.kunci, n),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
              _bayar(k, masalah),
            ],
          ),
        ],
      ),
    );
  }

  /// Promo yang dipilih, selama belanjanya masih memenuhi syarat.
  Promo? _promoTerpakai(Kios k) =>
      k.promo.where((p) => p.id == _promo && Keranjang.saya.total(k) >= p.minimal).firstOrNull;

  Widget _bayar(Kios k, String? masalah) {
    final keranjang = Keranjang.saya;
    final subtotal = keranjang.total(k);
    final promo = _promoTerpakai(k);
    final diskon = promo?.hitung(subtotal) ?? 0;
    return Kotak(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text('Cara bayar', style: tebal),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(child: _pilihan('tunai', 'Tunai', 'Bayar saat ambil', true)),
              const SizedBox(width: 8),
              Expanded(
                child: _pilihan('qris', 'QRIS', k.terimaQris ? 'Bayar sekarang' : 'Belum tersedia', k.terimaQris),
              ),
            ],
          ),
          const SizedBox(height: 14),
          TextField(
            controller: _catatan,
            maxLength: 200,
            decoration: const InputDecoration(labelText: 'Catatan (boleh kosong)', counterText: ''),
          ),
          const SizedBox(height: 14),
          if (k.promo.isNotEmpty) ...[
            const Text('Promo', style: tebal),
            for (final p in k.promo) _barisPromo(p, subtotal, promo?.id == p.id),
            const SizedBox(height: 10),
          ],
          BarisNilai('Subtotal ${keranjang.jumlahKios(k.id)} item', rupiah(subtotal)),
          if (diskon > 0) BarisNilai('Potongan promo', '−${rupiah(diskon)}'),
          BarisNilai('Perkiraan siap', '± ${k.estimasi} menit'),
          BarisNilai('Total bayar', rupiah(subtotal - diskon), gaya: judulKecil.copyWith(fontSize: 22)),
          const SizedBox(height: 8),
          FilledButton(
            style: gayaEmas,
            onPressed: _sibuk || !k.buka || masalah != null ? null : _kirim,
            child: Text(!k.buka ? k.keteranganBuka : (_sibuk ? 'Mengirim' : 'Kirim pesanan')),
          ),
        ],
      ),
    );
  }

  Widget _barisPromo(Promo p, int subtotal, bool dipilih) {
    final kurang = p.minimal - subtotal;
    return Semantics(
      checked: dipilih,
      child: InkWell(
        onTap: kurang > 0 ? null : () => setState(() => _promo = dipilih ? null : p.id),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 10),
          child: Row(
            children: [
              Icon(
                dipilih ? Icons.check_box : Icons.check_box_outline_blank,
                color: kurang > 0 ? Warna.bingkai : Warna.zamrud,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Kupon(p.kode),
                    const SizedBox(height: 4),
                    Text(kurang > 0 ? 'Belanja ${rupiah(kurang)} lagi untuk memakainya' : p.judul, style: redup),
                  ],
                ),
              ),
              if (kurang <= 0) Text('−${rupiah(p.hitung(subtotal))}', style: tebal),
            ],
          ),
        ),
      ),
    );
  }

  Widget _pilihan(String nilai, String nama, String keterangan, bool aktif) {
    final dipilih = _metode == nilai;
    return Semantics(
      inMutuallyExclusiveGroup: true,
      checked: dipilih,
      enabled: aktif,
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: aktif ? () => setState(() => _metode = nilai) : null,
        child: Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: dipilih ? const Color(0xFFFBF6E8) : (aktif ? Colors.white : Warna.latar),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: dipilih ? Warna.emas : Warna.bingkai, width: dipilih ? 2 : 1.5),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [Text(nama, style: tebal), Text(keterangan, style: redup)],
          ),
        ),
      ),
    );
  }
}
