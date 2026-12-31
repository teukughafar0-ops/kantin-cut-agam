import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../layanan/keranjang.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/penilaian.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';
import 'detail.dart';

class HalamanPesanan extends StatelessWidget {
  final VoidCallback bukaKeranjang;

  const HalamanPesanan({super.key, required this.bukaKeranjang});

  Future<void> _pesanLagi(BuildContext context, Pesanan p) async {
    final papan = ScaffoldMessenger.of(context)..hideCurrentSnackBar();
    var dilewati = p.item.length;
    final berhasil = await jalankan(context, () async {
      final kios = await Api.kios();
      Keranjang.saya.segarkan(kios);
      if (kios.isNotEmpty) dilewati = Keranjang.saya.pesanLagi(kios.first, p);
    });
    if (!berhasil) return;
    if (dilewati == p.item.length) {
      papan.showSnackBar(const SnackBar(content: Text('Menu pesanan ini sedang habis atau sudah berubah.')));
      return;
    }
    if (dilewati > 0) {
      papan.showSnackBar(SnackBar(content: Text('$dilewati menu dilewati karena habis atau sudah berubah.')));
    }
    bukaKeranjang();
  }

  @override
  Widget build(BuildContext context) => Pemuat<List<Pesanan>>(
        ambil: Api.pesananSaya,
        buat: (context, pesanan, muatUlang) => IsiHalaman(
          children: [
            Text('Pesanan saya', style: judulBesar),
            const SizedBox(height: 16),
            if (pesanan.isEmpty)
              const Kosong(judulTeks: 'Belum ada pesanan', keterangan: 'Nomor antreanmu akan muncul di sini.'),
            for (final p in pesanan)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Kotak(
                  padding: EdgeInsets.zero,
                  child: InkWell(
                    onTap: () async {
                      await Navigator.push(
                        context,
                        MaterialPageRoute<void>(builder: (_) => HalamanDetail(id: p.id)),
                      );
                      await muatUlang();
                    },
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Row(
                        children: [
                          TagAntrean(p),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(p.item.map((i) => '${i.jumlah} ${i.nama}').join(', '), style: tebal),
                                Text(p.waktu, style: redup),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [Text(rupiah(p.total), style: tebal), Text(p.labelStatus, style: redup),
                              if (p.bisaDiulas) const Text('Beri nilai', style: harga),
                              if (p.bintang != null) Bintang(p.bintang!, ukuran: 15),
                              if (p.status == 'selesai')
                                TextButton(onPressed: () => _pesanLagi(context, p), child: const Text('Pesan lagi')),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
          ],
        ),
      );
}
