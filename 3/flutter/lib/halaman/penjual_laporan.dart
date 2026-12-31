import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';

class HalamanLaporan extends StatefulWidget {
  const HalamanLaporan({super.key});

  @override
  State<HalamanLaporan> createState() => _HalamanLaporanState();
}

class _HalamanLaporanState extends State<HalamanLaporan> {
  int _hari = 7;

  Future<Laporan> _ambil() {
    final kini = DateTime.now();
    final sampai = DateTime(kini.year, kini.month, kini.day);
    return Api.laporan(DateTime(kini.year, kini.month, kini.day - (_hari - 1)), sampai);
  }

  @override
  Widget build(BuildContext context) => Pemuat<Laporan>(
        key: ValueKey(_hari),
        ambil: _ambil,
        buat: (context, l, _) => IsiHalaman(
          children: [
            Text('Laporan penjualan', style: judulBesar),
            const SizedBox(height: 16),
            SegmentedButton<int>(
              segments: const [
                ButtonSegment(value: 1, label: Text('Hari ini')),
                ButtonSegment(value: 7, label: Text('7 hari')),
                ButtonSegment(value: 30, label: Text('30 hari')),
              ],
              selected: {_hari},
              showSelectedIcon: false,
              onSelectionChanged: (pilihan) => setState(() => _hari = pilihan.first),
            ),
            const SizedBox(height: 16),
            Kisi(
              minimal: 400,
              children: [
                Kotak(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Text('Penjualan'),
                      Text(rupiah(l.omzet), style: angkaBesar),
                      Text('dari ${l.pesanan} pesanan selesai', style: redup),
                      if (l.harian.length > 1) ...[const SizedBox(height: 16), _Grafik(l.harian)],
                      const SizedBox(height: 12),
                      BarisNilai('Tunai', rupiah(l.tunai)),
                      BarisNilai('QRIS', rupiah(l.qris)),
                      if (l.diskon > 0) BarisNilai('Potongan promo', rupiah(l.diskon)),
                      if (l.tidakDiambil > 0)
                        BarisNilai('Tidak diambil (${l.tidakDiambil} pesanan)', rupiah(l.nilaiTidakDiambil)),
                    ],
                  ),
                ),
                if (l.jam.isNotEmpty) _JamRamai(l.jam),
                Kotak(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text('Menu terlaris', style: judul),
                      const SizedBox(height: 6),
                      if (l.terlaris.isEmpty) const Text('Belum ada penjualan pada tanggal ini.', style: redup),
                      for (final t in l.terlaris) BarisNilai(t.nama, '${t.terjual} terjual'),
                    ],
                  ),
                ),
              ],
            ),
          ],
        ),
      );
}

/// Banyaknya pesanan tiap jam, untuk melihat kapan kios paling ramai.
class _JamRamai extends StatelessWidget {
  final List<({int jam, int pesanan})> jam;

  const _JamRamai(this.jam);

  @override
  Widget build(BuildContext context) {
    final puncak = jam.fold(1, (a, j) => j.pesanan > a ? j.pesanan : a);
    return Kotak(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text('Jam ramai', style: judul),
          const SizedBox(height: 8),
          for (final j in jam)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 5),
              child: Row(
                children: [
                  SizedBox(width: 48, child: Text('${j.jam.toString().padLeft(2, '0')}.00', style: redup)),
                  Expanded(
                    child: LinearProgressIndicator(
                      value: j.pesanan / puncak,
                      minHeight: 9,
                      borderRadius: BorderRadius.circular(9),
                      backgroundColor: Warna.garis,
                      color: j.pesanan == puncak ? Warna.emas : Warna.zamrud,
                    ),
                  ),
                  SizedBox(width: 36, child: Text('${j.pesanan}', textAlign: TextAlign.end)),
                ],
              ),
            ),
        ],
      ),
    );
  }
}

class _Grafik extends StatelessWidget {
  final List<({String tanggal, int omzet})> harian;

  const _Grafik(this.harian);

  // 2026-12-31 menjadi 31/12
  static String _singkat(String t) => '${t.substring(8, 10)}/${t.substring(5, 7)}';

  @override
  Widget build(BuildContext context) {
    final tertinggi = harian.fold(0, (a, h) => h.omzet > a ? h.omzet : a);
    return Column(
      children: [
        SizedBox(
          height: 140,
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              for (final h in harian)
                Expanded(
                  child: Container(
                    margin: const EdgeInsets.symmetric(horizontal: 1),
                    height: tertinggi == 0 ? 0 : 140 * h.omzet / tertinggi,
                    decoration: BoxDecoration(
                      color: h.omzet == tertinggi ? Warna.emas : Warna.zamrud,
                      borderRadius: const BorderRadius.vertical(top: Radius.circular(4)),
                    ),
                  ),
                ),
            ],
          ),
        ),
        const Divider(color: Warna.garis, height: 8),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(_singkat(harian.first.tanggal), style: redup),
            Text('Tertinggi ${rupiah(tertinggi)}', style: redup),
            Text(_singkat(harian.last.tanggal), style: redup),
          ],
        ),
      ],
    );
  }
}
