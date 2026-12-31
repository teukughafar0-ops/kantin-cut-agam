import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../layanan/keranjang.dart';
import '../layanan/pantau.dart';
import '../tampilan/rangka.dart';
import 'akun.dart';
import 'favorit.dart';
import 'kantin.dart';
import 'keranjang.dart';
import 'pesanan.dart';

class RumahMahasiswa extends StatefulWidget {
  const RumahMahasiswa({super.key});

  @override
  State<RumahMahasiswa> createState() => _RumahMahasiswaState();
}

class _RumahMahasiswaState extends State<RumahMahasiswa> {
  int _tab = 0;

  @override
  void initState() {
    super.initState();
    _lanjutkanPantau();
  }

  /// Lanjutkan memantau pesanan yang masih berjalan sejak aplikasi terakhir dibuka.
  Future<void> _lanjutkanPantau() async {
    try {
      final pesanan = await Api.pesananSaya();
      if (pesanan.any((p) => p.status == 'menunggu' || p.status == 'diproses')) await Pantau.mulai();
    } on GalatApi {
      // Halaman utama sudah menampilkan pesannya kalau server tidak terjangkau.
    }
  }

  void _pindah(int tab) => setState(() => _tab = tab);

  @override
  Widget build(BuildContext context) => ListenableBuilder(
        listenable: Keranjang.saya,
        builder: (context, _) => Rangka(
          tab: _tab,
          pindah: _pindah,
          tujuan: [
            (ikon: Icons.ramen_dining_outlined, label: 'Menu', lencana: 0),
            (ikon: Icons.shopping_basket_outlined, label: 'Keranjang', lencana: Keranjang.saya.jumlahSemua),
            (ikon: Icons.receipt_long_outlined, label: 'Pesanan', lencana: 0),
            (ikon: Icons.favorite_border, label: 'Favorit', lencana: 0),
            (ikon: Icons.person_outline, label: 'Akun', lencana: 0),
          ],
          isi: switch (_tab) {
            0 => const HalamanKantin(),
            1 => HalamanKeranjang(bukaKantin: () => _pindah(0)),
            2 => HalamanPesanan(bukaKeranjang: () => _pindah(1)),
            3 => const HalamanFavorit(),
            _ => const HalamanAkun(),
          },
        ),
      );
}
