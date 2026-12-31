import 'package:flutter/services.dart';

import 'sesi.dart';

/// Notifikasi Android. Bagian aslinya ada di PantauService.kt dan Notif.kt.
class Pantau {
  Pantau._();

  static const _saluran = MethodChannel('kantin/pantau');

  /// Mulai memantau pesanan. Layanannya berhenti sendiri kalau tidak ada yang ditunggu.
  static Future<void> mulai() async {
    final token = Sesi.saya.token;
    if (token == null) return;
    await _panggil('mulai', {'server': Sesi.saya.server, 'token': token});
  }

  static Future<void> berhenti() => _panggil('berhenti');

  static Future<void> mintaIzin() => _panggil('izin');

  static Future<void> beritahu(int id, String judul, String isi) =>
      _panggil('beritahu', {'id': id, 'judul': judul, 'isi': isi});

  static Future<void> _panggil(String nama, [Map<String, Object?>? isi]) async {
    try {
      await _saluran.invokeMethod<bool>(nama, isi);
    } on MissingPluginException {
      // Bukan Android: aplikasi tetap jalan tanpa notifikasi.
    } on PlatformException {
      // Notifikasi gagal tidak boleh mengganggu pesanan.
    }
  }
}
