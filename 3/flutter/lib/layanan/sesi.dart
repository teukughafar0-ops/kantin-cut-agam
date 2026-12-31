import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../model.dart';
import 'api.dart';
import 'favorit.dart';
import 'keranjang.dart';
import 'pantau.dart';

/// Menyimpan alamat server, token masuk, dan data pengguna.
class Sesi extends ChangeNotifier {
  Sesi._();
  static final Sesi saya = Sesi._();

  // 10.0.2.2 adalah alamat laptop jika dilihat dari emulator Android.
  static const serverAwal = 'http://10.0.2.2:8000';
  static const _simpanan = FlutterSecureStorage();

  String server = serverAwal;
  String? token;
  Pengguna? pengguna;
  bool siap = false;

  Future<void> mulai() async {
    try {
      server = await _simpanan.read(key: 'server') ?? serverAwal;
      token = await _simpanan.read(key: 'token');
    } catch (_) {
      await _simpanan.deleteAll();
    }
    if (token != null) {
      try {
        pengguna = await Api.saya();
      } on GalatApi {
        // Pengguna tetap kosong, jadi halaman masuk yang tampil.
      }
    }
    siap = true;
    notifyListeners();
  }

  Future<void> aturServer(String alamat) async {
    var a = alamat.trim();
    if (!a.startsWith('http://') && !a.startsWith('https://')) a = 'http://$a';
    while (a.endsWith('/')) {
      a = a.substring(0, a.length - 1);
    }
    server = a;
    await _simpanan.write(key: 'server', value: a);
  }

  Future<void> simpan(String tokenBaru, Pengguna p) async {
    token = tokenBaru;
    pengguna = p;
    await _simpanan.write(key: 'token', value: tokenBaru);
    notifyListeners();
  }

  void perbarui(Pengguna p) {
    pengguna = p;
    notifyListeners();
  }

  Future<void> hapus() async {
    token = null;
    pengguna = null;
    Keranjang.saya.kosongkan();
    Favorit.saya.segarkan(const []);
    await Pantau.berhenti();
    await _simpanan.delete(key: 'token');
    notifyListeners();
  }
}
