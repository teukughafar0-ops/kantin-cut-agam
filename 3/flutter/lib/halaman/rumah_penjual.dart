import 'dart:async';

import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../layanan/pantau.dart';
import '../tampilan/rangka.dart';
import 'akun.dart';
import 'penjual_antrean.dart';
import 'penjual_beranda.dart';
import 'penjual_laporan.dart';
import 'penjual_menu.dart';

class RumahPenjual extends StatefulWidget {
  const RumahPenjual({super.key});

  @override
  State<RumahPenjual> createState() => _RumahPenjualState();
}

class _RumahPenjualState extends State<RumahPenjual> {
  int _tab = 0;
  int _perlu = 0;
  Set<int>? _dikenal;
  bool _sibuk = false;
  Timer? _jam;

  @override
  void initState() {
    super.initState();
    Pantau.mintaIzin();
    _periksa();
    _jam = Timer.periodic(const Duration(seconds: 6), (_) => _periksa());
  }

  @override
  void dispose() {
    _jam?.cancel();
    super.dispose();
  }

  /// HP penjual berbunyi setiap ada pesanan baru, di tab mana pun.
  /// Pesanan QRIS baru dihitung setelah pembeli membayar, sama seperti di web.
  Future<void> _periksa() async {
    if (_sibuk) return;
    _sibuk = true;
    try {
      final data = await Api.antrean();
      if (!mounted) return;
      final perlu = data.pesanan.where((p) => p.status == 'menunggu' && !p.perluBayar).toList();
      final dikenal = _dikenal;
      if (dikenal != null) {
        for (final p in perlu.where((p) => !dikenal.contains(p.id))) {
          Pantau.beritahu(p.id, 'Pesanan baru ${p.antrean}', p.item.map((i) => '${i.jumlah} ${i.nama}').join(', '));
        }
      }
      _dikenal = {for (final p in perlu) p.id};
      if (_perlu != perlu.length) setState(() => _perlu = perlu.length);
    } on GalatApi {
      // Dicoba lagi 6 detik berikutnya. Halaman yang terbuka sudah menampilkan pesannya.
    } finally {
      _sibuk = false;
    }
  }

  @override
  Widget build(BuildContext context) => Rangka(
        tab: _tab,
        pindah: (i) => setState(() => _tab = i),
        tujuan: [
          (ikon: Icons.home_outlined, label: 'Beranda', lencana: 0),
          (ikon: Icons.receipt_long_outlined, label: 'Pesanan', lencana: _perlu),
          (ikon: Icons.ramen_dining_outlined, label: 'Menu', lencana: 0),
          (ikon: Icons.bar_chart, label: 'Laporan', lencana: 0),
          (ikon: Icons.person_outline, label: 'Akun', lencana: 0),
        ],
        isi: switch (_tab) {
          0 => HalamanBerandaPenjual(bukaPesanan: () => setState(() => _tab = 1)),
          1 => const HalamanAntrean(),
          2 => const HalamanMenuPenjual(),
          3 => const HalamanLaporan(),
          _ => const HalamanAkun(),
        },
      );
}
