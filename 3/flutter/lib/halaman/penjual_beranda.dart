import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/penilaian.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';
import 'pengembalian.dart';
import 'penjual_promo.dart';
import 'ulasan.dart';

/// Ringkasan hari ini untuk penjual.
class HalamanBerandaPenjual extends StatelessWidget {
  final VoidCallback bukaPesanan;

  const HalamanBerandaPenjual({super.key, required this.bukaPesanan});

  @override
  Widget build(BuildContext context) => Pemuat<Beranda>(
        ambil: Api.berandaPenjual,
        setiap: const Duration(seconds: 15),
        buat: (context, b, muatUlang) {
          Future<void> buka(Widget halaman) async {
            await Navigator.push(context, MaterialPageRoute<void>(builder: (_) => halaman));
            await muatUlang();
          }

          return IsiHalaman(
            sampul: Songket(
              warna: Warna.zamrud,
              padding: const EdgeInsets.fromLTRB(18, 24, 18, 24),
              child: Center(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 1120),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(b.kios.nama, style: judulBesar.copyWith(color: Colors.white)),
                      Text(b.kios.keteranganBuka, style: const TextStyle(color: Color(0xFFE3ECE7))),
                      const SizedBox(height: 18),
                      const Text('Penjualan hari ini', style: TextStyle(color: Colors.white)),
                      Text(rupiah(b.omzet), style: angkaBesar.copyWith(fontSize: 44, color: Warna.emas)),
                      Text(
                        '${b.selesai} pesanan selesai. Hari yang sama minggu lalu: ${rupiah(b.omzetLalu)}.',
                        style: const TextStyle(color: Color(0xFFE3ECE7)),
                      ),
                    ],
                  ),
                ),
              ),
            ),
            children: [
              Kisi(
                minimal: 150,
                jarak: 10,
                children: [
                  Petak(b.menunggu, 'Menunggu', tekan: bukaPesanan),
                  Petak(b.diproses, 'Disiapkan', tekan: bukaPesanan),
                  Petak(b.siap, 'Siap diambil', tekan: bukaPesanan),
                  Petak(
                    b.perluDikembalikan,
                    'Perlu dikembalikan',
                    perhatian: b.perluDikembalikan > 0,
                    tekan: () => buka(const HalamanPengembalian()),
                  ),
                ],
              ),
              const SizedBox(height: 18),
              Kisi(
                minimal: 320,
                children: [
                  Kotak(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text('Ulasan', style: judul),
                        const SizedBox(height: 6),
                        Nilai(b.kios),
                        Text('${b.belumDibalas} ulasan belum dibalas', style: redup),
                        const SizedBox(height: 12),
                        OutlinedButton(onPressed: () => buka(const HalamanUlasan()), child: const Text('Lihat ulasan')),
                      ],
                    ),
                  ),
                  _daftar('Terlaris 30 hari', b.laris, (n) => '$n terjual', 'Belum ada penjualan.'),
                  _daftar('Stok menipis', b.menipis, (n) => n == 0 ? 'Habis' : 'Tinggal $n', 'Semua stok masih aman.'),
                  Kotak(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text('Promo', style: judul),
                        const SizedBox(height: 12),
                        OutlinedButton(onPressed: () => buka(const HalamanPromo()), child: const Text('Lihat promo')),
                      ],
                    ),
                  ),
                ],
              ),
            ],
          );
        },
      );

  Widget _daftar(
    String nama,
    List<({String nama, int jumlah})> isi,
    String Function(int n) tulis,
    String kosong,
  ) =>
      Kotak(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(nama, style: judul),
            const SizedBox(height: 6),
            if (isi.isEmpty) Text(kosong, style: redup),
            for (final i in isi) BarisNilai(i.nama, tulis(i.jumlah)),
          ],
        ),
      );
}
