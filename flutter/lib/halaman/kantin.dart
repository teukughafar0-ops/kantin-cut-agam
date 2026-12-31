import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../layanan/favorit.dart';
import '../layanan/keranjang.dart';
import '../layanan/sesi.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/penilaian.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';
import 'baris_menu.dart';
import 'ulasan.dart';

/// Halaman utama mahasiswa: seluruh menu kantin dalam satu daftar.
class HalamanKantin extends StatefulWidget {
  const HalamanKantin({super.key});

  @override
  State<HalamanKantin> createState() => _HalamanKantinState();
}

class _HalamanKantinState extends State<HalamanKantin> {
  static const _kategori = {
    'makanan': ('Makanan', Icons.ramen_dining_outlined),
    'minuman': ('Minuman', Icons.local_cafe_outlined),
    'camilan': ('Camilan', Icons.bakery_dining_outlined),
  };

  final _daftar = GlobalKey();
  String _cari = '';
  String? _pilihan;

  Future<List<Kios>> _ambil() async {
    final kios = await Api.kios();
    Keranjang.saya.segarkan(kios);
    Favorit.saya.segarkan(kios);
    return kios;
  }

  void _pilih(String? kategori) {
    setState(() => _pilihan = kategori);
    // Mulai lagi dari menu pertama, tepat di bawah baris kategori.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final daftar = _daftar.currentContext;
      if (daftar != null) {
        Scrollable.ensureVisible(daftar, duration: const Duration(milliseconds: 250), curve: Curves.easeOut);
      }
    });
  }

  @override
  Widget build(BuildContext context) => Pemuat<List<Kios>>(
        ambil: _ambil,
        buat: (context, kios, _) {
          final k = kios.firstOrNull;
          if (k == null) {
            return IsiHalaman(
              sampul: _sampul(null),
              children: const [
                Kosong(judulTeks: 'Kantin belum siap', keterangan: 'Admin belum mengisi data kantin. Coba lagi nanti.'),
              ],
            );
          }
          return IsiMenempel(
            sampul: _sampul(k),
            atas: [
              if (_cari.trim().isEmpty && k.promo.isNotEmpty) _Geser([for (final p in k.promo) _KartuPromo(p)]),
            ],
            tinggiLekat: MediaQuery.textScalerOf(context).scale(22) + 40,
            lekat: _baris(),
            children: [
              Column(key: _daftar, crossAxisAlignment: CrossAxisAlignment.stretch, children: _menu(k)),
            ],
          );
        },
      );

  Widget _sampul(Kios? k) => Songket(
        warna: Warna.zamrud,
        padding: const EdgeInsets.fromLTRB(18, 18, 18, 18),
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 1120),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  'Mau makan apa, ${(Sesi.saya.pengguna?.nama ?? '').split(' ').first}?',
                  style: judulBesar.copyWith(color: Colors.white, fontSize: 26),
                ),
                if (k != null) ...[
                  const SizedBox(height: 12),
                  TextField(
                    onChanged: (v) => setState(() => _cari = v),
                    decoration: const InputDecoration(
                      hintText: 'Cari menu, misalnya mi ayam',
                      prefixIcon: Icon(Icons.search),
                    ),
                  ),
                  const SizedBox(height: 8),
                  _InfoKantin(k),
                ],
              ],
            ),
          ),
        ),
      );

  Widget _baris() => SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            _tombol(null, 'Semua', null),
            for (final e in _kategori.entries) _tombol(e.key, e.value.$1, e.value.$2),
          ],
        ),
      );

  Widget _tombol(String? kunci, String label, IconData? ikon) {
    final aktif = _pilihan == kunci;
    return Semantics(
      button: true,
      selected: aktif,
      child: Padding(
        padding: const EdgeInsets.only(right: 6),
        child: Material(
          color: aktif ? Warna.zamrud : Colors.transparent,
          borderRadius: BorderRadius.circular(12),
          child: InkWell(
            borderRadius: BorderRadius.circular(12),
            onTap: () => _pilih(kunci),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 13),
              child: Row(
                children: [
                  if (ikon != null) ...[
                    Icon(ikon, size: 20, color: aktif ? Warna.emas : Warna.redup),
                    const SizedBox(width: 6),
                  ],
                  Text(label, style: tebal.copyWith(color: aktif ? Colors.white : Warna.tinta)),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  List<Menu> _terlaris(Kios k) => k.menu.where((m) => m.terjual > 0 && m.tersedia).toList()
    ..sort((a, b) => b.terjual.compareTo(a.terjual));

  List<Widget> _menu(Kios k) {
    final kata = _cari.trim().toLowerCase();
    final cocok = k.menu.where((m) => m.nama.toLowerCase().contains(kata)).toList();
    final andalan = _terlaris(k).take(3).map((m) => m.id).toSet();
    final bagian = _kategori.entries
        .where((e) => _pilihan == null || _pilihan == e.key)
        .where((e) => cocok.any((m) => m.kategori == e.key));
    return [
      if (!k.buka) ...[
        Text(
          '${k.keteranganBuka}. Pesanan belum bisa dikirim.',
          style: const TextStyle(color: Warna.merah, fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 14),
      ],
      if (bagian.isEmpty)
        const Kosong(judulTeks: 'Menu tidak ditemukan', keterangan: 'Coba kata yang lebih pendek, misalnya "ayam".'),
      for (final e in bagian) ...[
        Text(e.value.$1, style: judul),
        const SizedBox(height: 10),
        Kisi(
          minimal: 340,
          jarak: 8,
          children: [
            for (final m in cocok)
              if (m.kategori == e.key) BarisMenu(kios: k, menu: m, terlaris: andalan.contains(m.id)),
          ],
        ),
        const SizedBox(height: 26),
      ],
    ];
  }
}

/// Penilaian, perkiraan siap, antrean, dan status buka dalam satu baris.
class _InfoKantin extends StatelessWidget {
  final Kios kios;

  const _InfoKantin(this.kios);

  @override
  Widget build(BuildContext context) {
    const gaya = TextStyle(color: Color(0xFFD5E3DC), fontSize: 15);
    return Wrap(
      spacing: 16,
      runSpacing: 2,
      crossAxisAlignment: WrapCrossAlignment.center,
      children: [
        InkWell(
          onTap: () => Navigator.push(
            context,
            MaterialPageRoute<void>(builder: (_) => HalamanUlasan(kios: kios)),
          ),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 6),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(Icons.star_rounded, size: 20, color: Warna.emas),
                const SizedBox(width: 4),
                Text(
                  kios.rating == null
                      ? 'Belum ada ulasan'
                      : '${kios.rating!.toStringAsFixed(1).replaceAll('.', ',')} (${kios.jumlahUlasan} ulasan)',
                  style: gaya.copyWith(
                    color: Colors.white,
                    decoration: TextDecoration.underline,
                    decorationColor: Colors.white,
                  ),
                ),
              ],
            ),
          ),
        ),
        Text('± ${kios.estimasi} menit', style: gaya),
        Text('${kios.antrean} antrean', style: gaya),
        Text(kios.buka ? 'Buka' : 'Tutup', style: gaya.copyWith(color: Warna.emas, fontWeight: FontWeight.w700)),
      ],
    );
  }
}

/// Deretan kartu yang digeser ke samping. Semua kartu dibuat sama tinggi.
class _Geser extends StatelessWidget {
  final List<Widget> kartu;

  const _Geser(this.kartu);

  @override
  Widget build(BuildContext context) => SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              for (final k in kartu) Padding(padding: const EdgeInsets.only(right: 12), child: k),
            ],
          ),
        ),
      );
}

class _KartuPromo extends StatelessWidget {
  final Promo promo;

  const _KartuPromo(this.promo);

  @override
  Widget build(BuildContext context) => SizedBox(
        width: 300,
        child: Material(
          color: const Color(0xFF6F1526),
          borderRadius: BorderRadius.circular(14),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            child: Row(
              children: [
                Kupon(promo.kode),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(promo.judul, style: tebal.copyWith(color: Colors.white)),
                      Text(promo.syarat, style: const TextStyle(color: Color(0xFFF0E3E6), fontSize: 14)),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      );
}
