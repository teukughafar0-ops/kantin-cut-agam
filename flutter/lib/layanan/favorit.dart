import 'package:flutter/foundation.dart';

import '../model.dart';
import 'api.dart';

/// Menu yang disukai pengguna. Tampilan berubah dulu, lalu disimpan ke server.
class Favorit extends ChangeNotifier {
  Favorit._();
  static final Favorit saya = Favorit._();

  final Set<int> _id = {};

  bool ada(Menu m) => _id.contains(m.id);

  void segarkan(List<Kios> kios) {
    _id
      ..clear()
      ..addAll([
        for (final k in kios)
          for (final m in k.menu)
            if (m.favorit) m.id,
      ]);
    notifyListeners();
  }

  Future<void> ubah(Menu m) async {
    _balik(m.id);
    try {
      await Api.ubahFavorit(m.id);
    } on GalatApi {
      _balik(m.id);
      rethrow;
    }
  }

  void _balik(int id) {
    if (!_id.remove(id)) _id.add(id);
    notifyListeners();
  }
}
