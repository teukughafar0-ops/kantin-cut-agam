import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/penilaian.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';

/// Lihat dan hentikan promo. Membuat promo baru dilakukan lewat web.
class HalamanPromo extends StatelessWidget {
  const HalamanPromo({super.key});

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('Promo')),
        body: Pemuat<List<Promo>>(
          ambil: Api.promoSaya,
          buat: (context, promo, muatUlang) => IsiHalaman(
            lebar: 760,
            children: [
              const Text('Buat promo baru lewat web, di menu Beranda.', style: redup),
              const SizedBox(height: 14),
              if (promo.isEmpty)
                const Kosong(judulTeks: 'Belum ada promo', keterangan: 'Promo menarik pembeli di jam sepi.'),
              for (final p in promo)
                Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: Kotak(
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Kupon(p.kode),
                              const SizedBox(height: 8),
                              Text(p.judul, style: judulKecil),
                              Text(p.syarat, style: redup),
                              Text('Dipakai ${p.terpakai} kali'),
                            ],
                          ),
                        ),
                        Switch(
                          value: p.aktif,
                          onChanged: (aktif) async {
                            await jalankan(context, () => Api.aturPromo(p.id, aktif));
                            await muatUlang();
                          },
                        ),
                      ],
                    ),
                  ),
                ),
            ],
          ),
        ),
      );
}
