import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../layanan/favorit.dart';
import '../layanan/keranjang.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';
import 'baris_menu.dart';

class HalamanFavorit extends StatelessWidget {
  const HalamanFavorit({super.key});

  Future<List<Kios>> _ambil() async {
    final kios = await Api.kios();
    Keranjang.saya.segarkan(kios);
    Favorit.saya.segarkan(kios);
    return kios;
  }

  @override
  Widget build(BuildContext context) => Pemuat<List<Kios>>(
        ambil: _ambil,
        buat: (context, kios, _) => ListenableBuilder(
          listenable: Favorit.saya,
          builder: (context, _) {
            final daftarMenu = [
              for (final k in kios)
                for (final m in k.menu)
                  if (Favorit.saya.ada(m)) (kios: k, menu: m),
            ];
            return IsiHalaman(
              children: [
                Text('Favorit', style: judulBesar),
                const SizedBox(height: 16),
                if (daftarMenu.isEmpty)
                  const Kosong(
                    judulTeks: 'Belum ada menu favorit',
                    keterangan: 'Tekan tanda hati pada menu yang kamu suka supaya gampang dicari lagi.',
                  ),
                Kisi(
                  minimal: 340,
                  jarak: 10,
                  children: [
                    for (final d in daftarMenu)
                      BarisMenu(kios: d.kios, menu: d.menu),
                  ],
                ),
              ],
            );
          },
        ),
      );
}
