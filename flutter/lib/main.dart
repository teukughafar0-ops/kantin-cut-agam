import 'package:flutter/material.dart';

import 'halaman/ganti_sandi.dart';
import 'halaman/masuk.dart';
import 'halaman/rumah_mahasiswa.dart';
import 'halaman/rumah_penjual.dart';
import 'layanan/sesi.dart';
import 'tampilan/tema.dart';

final navigatorUtama = GlobalKey<NavigatorState>();

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  Sesi.saya.addListener(() {
    // Saat keluar atau sesi berakhir, tutup semua halaman yang masih terbuka.
    if (Sesi.saya.siap && Sesi.saya.pengguna == null) {
      navigatorUtama.currentState?.popUntil((rute) => rute.isFirst);
    }
  });
  Sesi.saya.mulai();
  runApp(const AplikasiKantin());
}

class AplikasiKantin extends StatelessWidget {
  const AplikasiKantin({super.key});

  @override
  Widget build(BuildContext context) => MaterialApp(
        title: 'Kantin Cut Agam',
        debugShowCheckedModeBanner: false,
        theme: buatTema(),
        navigatorKey: navigatorUtama,
        home: ListenableBuilder(
          listenable: Sesi.saya,
          builder: (context, _) {
            if (!Sesi.saya.siap) {
              return const Scaffold(body: Center(child: CircularProgressIndicator()));
            }
            if (Sesi.saya.pengguna?.harusGantiSandi ?? false) return const HalamanGantiSandi(wajib: true);
            return switch (Sesi.saya.pengguna?.peran) {
              null => const HalamanMasuk(),
              'penjual' => const RumahPenjual(),
              _ => const RumahMahasiswa(),
            };
          },
        ),
      );
}
