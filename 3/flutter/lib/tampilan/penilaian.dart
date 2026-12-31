import 'package:flutter/material.dart';

import '../layanan/favorit.dart';
import '../model.dart';
import 'komponen.dart';
import 'tema.dart';

/// Nilai rata-rata, contoh: bintang 4,2 (36).
class Nilai extends StatelessWidget {
  final Kios kios;

  const Nilai(this.kios, {super.key});

  @override
  Widget build(BuildContext context) {
    final rating = kios.rating;
    if (rating == null) return const Text('Belum ada penilaian', style: redup);
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        const Icon(Icons.star_rounded, color: Warna.emas, size: 21),
        const SizedBox(width: 4),
        Text(rating.toStringAsFixed(1).replaceAll('.', ','), style: tebal),
        const SizedBox(width: 4),
        Text('(${kios.jumlahUlasan})', style: redup),
      ],
    );
  }
}

class Bintang extends StatelessWidget {
  final int jumlah;
  final double ukuran;

  const Bintang(this.jumlah, {super.key, this.ukuran = 19});

  @override
  Widget build(BuildContext context) => Semantics(
        label: '$jumlah dari 5 bintang',
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            for (var i = 1; i <= 5; i++)
              Icon(Icons.star_rounded, size: ukuran, color: i <= jumlah ? Warna.emas : Warna.mati),
          ],
        ),
      );
}

class Kupon extends StatelessWidget {
  final String kode;

  const Kupon(this.kode, {super.key});

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
        decoration: BoxDecoration(
          color: const Color(0xFFF3E7C8),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: Warna.emasTua),
        ),
        child: Text(
          kode,
          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: Color(0xFF4A3606)),
        ),
      );
}

class IsiUlasan extends StatelessWidget {
  final Ulasan ulasan;

  const IsiUlasan(this.ulasan, {super.key});

  @override
  Widget build(BuildContext context) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [Text(ulasan.nama, style: judulKecil), Text(ulasan.waktu, style: redup)],
                ),
              ),
              Bintang(ulasan.bintang),
            ],
          ),
          if (ulasan.komentar != null) ...[const SizedBox(height: 6), Text(ulasan.komentar!)],
          if (ulasan.balasan != null)
            Container(
              margin: const EdgeInsets.only(top: 10),
              padding: const EdgeInsets.only(left: 12),
              decoration: const BoxDecoration(border: Border(left: BorderSide(color: Warna.emas, width: 3))),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [const Text('Balasan penjual', style: tebal), Text(ulasan.balasan!)],
              ),
            ),
        ],
      );
}

class TombolHati extends StatelessWidget {
  final Menu menu;

  const TombolHati(this.menu, {super.key});

  @override
  Widget build(BuildContext context) => ListenableBuilder(
        listenable: Favorit.saya,
        builder: (context, _) {
          final ada = Favorit.saya.ada(menu);
          return IconButton(
            onPressed: () => jalankan(context, () => Favorit.saya.ubah(menu)),
            icon: Icon(ada ? Icons.favorite : Icons.favorite_border, color: ada ? Warna.merah : Warna.redup),
            tooltip: ada ? 'Hapus ${menu.nama} dari favorit' : 'Favoritkan ${menu.nama}',
          );
        },
      );
}

/// Angka ringkas dengan keterangannya, dipakai di dasbor.
class Petak extends StatelessWidget {
  final int angka;
  final String keterangan;
  final bool perhatian;
  final VoidCallback? tekan;

  const Petak(this.angka, this.keterangan, {super.key, this.perhatian = false, this.tekan});

  @override
  Widget build(BuildContext context) => Material(
        color: perhatian ? const Color(0xFFFAE3E6) : Colors.white,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: BorderSide(color: perhatian ? const Color(0xFFEBB9C1) : Warna.garis),
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: tekan,
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('$angka', style: angkaBesar.copyWith(fontSize: 32, color: perhatian ? Warna.merah : Warna.tinta)),
                Text(keterangan, style: redup),
              ],
            ),
          ),
        ),
      );
}
