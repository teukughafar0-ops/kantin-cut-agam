import 'package:flutter/foundation.dart';

import '../model.dart';

/// Satu baris keranjang: menu beserta pilihannya.
class BarisKeranjang {
  final String kunci;
  final Menu menu;
  final List<Pilihan> pilihan;
  final int jumlah;
  final String? masalah;

  const BarisKeranjang({
    required this.kunci,
    required this.menu,
    required this.pilihan,
    required this.jumlah,
    this.masalah,
  });

  int get harga => pilihan.fold(menu.harga, (a, p) => a + p.harga);

  int get subtotal => harga * jumlah;

  String get opsi => pilihan.map((p) => p.nama).join(', ');
}

/// Isi keranjang, dikelompokkan per kios karena tiap kios punya antrean sendiri.
/// Kuncinya berisi nomor menu dan pilihannya, contoh "12" atau "12:3-7", sama dengan di server.
class Keranjang extends ChangeNotifier {
  Keranjang._();
  static final Keranjang saya = Keranjang._();

  static const maksimal = 20;

  final Map<int, Kios> kios = {};
  final Map<int, Map<String, int>> _isi = {};

  static String kunci(Menu m, [Iterable<Pilihan> pilihan = const []]) {
    final id = pilihan.map((p) => p.id).toList()..sort();
    return id.isEmpty ? '${m.id}' : '${m.id}:${id.join('-')}';
  }

  static int _menuId(String kunci) => int.parse(kunci.split(':').first);

  static List<int> _pilihanId(String kunci) =>
      kunci.contains(':') ? kunci.split(':')[1].split('-').map(int.parse).toList() : const <int>[];

  Map<String, int> isi(int idKios) => Map.of(_isi[idKios] ?? const <String, int>{});

  int jumlahKunci(Kios k, String kunci) => _isi[k.id]?[kunci] ?? 0;

  /// Jumlah satu menu, semua pilihannya digabung.
  int jumlah(Kios k, Menu m) =>
      isi(k.id).entries.where((e) => _menuId(e.key) == m.id).fold(0, (a, e) => a + e.value);

  int jumlahKios(int idKios) => isi(idKios).values.fold(0, (a, b) => a + b);

  int get jumlahSemua => kios.keys.fold(0, (a, id) => a + jumlahKios(id));

  List<BarisKeranjang> baris(Kios k) {
    final hasil = <BarisKeranjang>[];
    for (final e in isi(k.id).entries) {
      final menu = k.menu.where((m) => m.id == _menuId(e.key)).firstOrNull;
      if (menu == null) continue;
      final id = _pilihanId(e.key);
      final pilihan = [
        for (final g in menu.grup)
          for (final p in g.pilihan)
            if (id.contains(p.id)) p,
      ];
      hasil.add(
        BarisKeranjang(
          kunci: e.key,
          menu: menu,
          pilihan: pilihan,
          jumlah: e.value,
          masalah: _masalah(k, menu, pilihan),
        ),
      );
    }
    return hasil;
  }

  String? _masalah(Kios k, Menu m, List<Pilihan> pilihan) {
    if (!m.tersedia) return '${m.nama} sedang habis.';
    final stok = m.stok;
    if (stok != null && jumlah(k, m) > stok) return '${m.nama} tinggal $stok.';
    for (final p in pilihan) {
      if (!p.tersedia) return '${p.nama} sedang habis.';
    }
    return null;
  }

  int total(Kios k) => baris(k).fold(0, (a, b) => a + b.subtotal);

  void atur(Kios k, String kunci, int jumlahBaru) {
    final isiKios = _isi.putIfAbsent(k.id, () => {});
    if (jumlahBaru <= 0) {
      isiKios.remove(kunci);
    } else {
      isiKios[kunci] = jumlahBaru > maksimal ? maksimal : jumlahBaru;
    }
    _rapikan(k);
    notifyListeners();
  }

  /// Masukkan lagi isi pesanan lama. Menghasilkan banyaknya menu yang dilewati.
  int pesanLagi(Kios k, Pesanan p) {
    var dilewati = 0;
    for (final i in p.item) {
      final kunci = i.kunci;
      final menu = kunci == null ? null : k.menu.where((m) => m.id == _menuId(kunci)).firstOrNull;
      if (kunci == null || menu == null || !_masihAda(menu, kunci) || !menu.tersedia) {
        dilewati++;
        continue;
      }
      atur(k, kunci, i.jumlah);
    }
    return dilewati;
  }

  /// Semua pilihan di kunci masih ada, dan kelompok wajibnya terisi.
  bool _masihAda(Menu m, String kunci) {
    final id = _pilihanId(kunci).toSet();
    final ada = {
      for (final g in m.grup)
        for (final p in g.pilihan)
          if (p.tersedia) p.id,
    };
    return ada.containsAll(id) && m.grup.every((g) => !g.wajib || g.pilihan.any((p) => id.contains(p.id)));
  }

  void hapusKios(int idKios) {
    _isi.remove(idKios);
    kios.remove(idKios);
    notifyListeners();
  }

  /// Dipanggil setelah data kios dimuat ulang, supaya harga, stok, dan jam buka selalu terbaru.
  /// Baris yang menu atau pilihannya sudah dihapus penjual ikut dibuang.
  void segarkan(List<Kios> terbaru) {
    for (final k in terbaru) {
      final isiKios = _isi[k.id];
      if (isiKios == null) continue;
      isiKios.removeWhere((kunci, _) {
        final menu = k.menu.where((m) => m.id == _menuId(kunci)).firstOrNull;
        if (menu == null) return true;
        final ada = {for (final g in menu.grup) ...g.pilihan.map((p) => p.id)};
        return !ada.containsAll(_pilihanId(kunci));
      });
      _rapikan(k);
    }
    notifyListeners();
  }

  void kosongkan() {
    _isi.clear();
    kios.clear();
    notifyListeners();
  }

  void _rapikan(Kios k) {
    if (_isi[k.id]?.isEmpty ?? true) {
      _isi.remove(k.id);
      kios.remove(k.id);
    } else {
      kios[k.id] = k;
    }
  }
}
