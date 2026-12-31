import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../model.dart';
import 'sesi.dart';

class GalatApi implements Exception {
  final String pesan;
  GalatApi(this.pesan);

  @override
  String toString() => pesan;
}

/// Semua komunikasi dengan server Laravel ada di sini.
class Api {
  Api._();

  static Uri _alamat(String jalur) => Uri.parse('${Sesi.saya.server}/api$jalur');

  static Map<String, String> get kepala => {
        'Accept': 'application/json',
        if (Sesi.saya.token != null) 'Authorization': 'Bearer ${Sesi.saya.token}',
      };

  static String alamatBukti(int idPesanan) => _alamat('/pesanan/$idPesanan/bukti').toString();

  static Future<Map<String, dynamic>> _unggah(String jalur, String nama, String lokasiFile) async {
    final permintaan = http.MultipartRequest('POST', _alamat(jalur))
      ..headers.addAll(kepala)
      ..files.add(await http.MultipartFile.fromPath(nama, lokasiFile));
    return _jalankan(() async => http.Response.fromStream(await permintaan.send()), detik: 60);
  }

  // Akun
  static Future<void> masuk(String email, String sandi) async {
    final j = await _kirim('/masuk', {'email': email, 'password': sandi});
    await Sesi.saya.simpan(j['token'] as String, Pengguna.dariJson(j['user'] as Map<String, dynamic>));
  }

  static Future<void> daftarAkun({
    required String nama,
    required String nim,
    required String email,
    required String sandi,
    required String ulangi,
  }) async {
    final j = await _kirim('/daftar', {
      'nama': nama,
      'nim': nim,
      'email': email,
      'password': sandi,
      'password_confirmation': ulangi,
    });
    await Sesi.saya.simpan(j['token'] as String, Pengguna.dariJson(j['user'] as Map<String, dynamic>));
  }

  static Future<Pengguna> saya() async {
    final j = await _ambil('/saya');
    return Pengguna.dariJson(j['user'] as Map<String, dynamic>);
  }

  static Future<Pengguna> gantiSandi(String lama, String baru, String ulangi) async {
    final j = await _kirim('/sandi', {'sandi_lama': lama, 'password': baru, 'password_confirmation': ulangi});
    return Pengguna.dariJson(j['user'] as Map<String, dynamic>);
  }

  /// Mengirim permintaan ke admin dan mengembalikan penjelasan langkah berikutnya.
  static Future<String> lupaSandi(String email) async =>
      (await _kirim('/lupa-sandi', {'email': email}))['message'] as String;

  static Future<void> keluar() async {
    try {
      await _kirim('/keluar', {});
    } on GalatApi {
      // Tetap keluar dari HP walaupun server sedang tidak terjangkau.
    }
    await Sesi.saya.hapus();
  }

  // Mahasiswa
  static Future<List<Kios>> kios() async => daftar((await _ambil('/kios'))['kios'], Kios.dariJson);

  static Future<List<Pesanan>> pesananSaya() async =>
      daftar((await _ambil('/pesanan'))['pesanan'], Pesanan.dariJson);

  static Future<Pesanan> pesanan(int id) async => _pesanan(await _ambil('/pesanan/$id'));

  static Future<Pesanan> pesan({
    required int idKios,
    required Map<String, int> isi,
    required String metode,
    required String catatan,
    int? promo,
  }) async {
    final j = await _kirim('/kios/$idKios/pesan', {
      'metode': metode,
      'catatan': catatan.isEmpty ? null : catatan,
      'promo': promo,
      'item': [
        for (final e in isi.entries) {'kunci': e.key, 'jumlah': e.value},
      ],
    });
    return _pesanan(j);
  }

  static Future<RingkasAkun> ringkasAkun() async =>
      RingkasAkun.dariJson((await _ambil('/akun'))['ringkas'] as Map<String, dynamic>);

  static Future<Pengguna> ubahNama(String nama) async =>
      Pengguna.dariJson((await _kirim('/akun', {'nama': nama}))['user'] as Map<String, dynamic>);

  static Future<void> ubahFavorit(int idMenu) => _kirim('/favorit/$idMenu', {});

  static Future<List<Ulasan>> ulasan(int idKios) async =>
      daftar((await _ambil('/kios/$idKios/ulasan'))['ulasan'], Ulasan.dariJson);

  static Future<void> ulas(int idPesanan, int bintang, String komentar) =>
      _kirim('/pesanan/$idPesanan/ulas', {'bintang': bintang, 'komentar': komentar.isEmpty ? null : komentar});

  static Future<Pesanan> batalkan(int id) async => _pesanan(await _kirim('/pesanan/$id/batal', {}));

  static Future<Pesanan> kirimBukti(int id, String lokasiFile) async =>
      _pesanan(await _unggah('/pesanan/$id/bukti', 'bukti', lokasiFile));

  // Penjual
  static Future<Beranda> berandaPenjual() async => Beranda.dariJson(await _ambil('/penjual/beranda'));

  static Future<List<Ulasan>> ulasanSaya() async =>
      daftar((await _ambil('/penjual/ulasan'))['ulasan'], Ulasan.dariJson);

  static Future<void> balasUlasan(int id, String balasan) => _kirim('/penjual/ulasan/$id', {'balasan': balasan});

  static Future<List<Promo>> promoSaya() async => daftar((await _ambil('/penjual/promo'))['promo'], Promo.dariJson);

  static Future<void> aturPromo(int id, bool aktif) => _kirim('/penjual/promo/$id', {'aktif': aktif});

  static Future<({Kios kios, List<Pesanan> pesanan, int perluDikembalikan})> antrean() async {
    final j = await _ambil('/penjual/antrean');
    return (
      kios: Kios.dariJson(j['kios'] as Map<String, dynamic>),
      pesanan: daftar(j['pesanan'], Pesanan.dariJson),
      perluDikembalikan: (j['perlu_dikembalikan'] as int?) ?? 0,
    );
  }

  static Future<void> aksiPesanan(int id, String aksi) => _kirim('/penjual/pesanan/$id', {'aksi': aksi});

  static Future<void> bukaKios(bool buka) => _kirim('/penjual/buka', {'buka': buka});

  static Future<List<Menu>> menuSaya() async => daftar((await _ambil('/penjual/menu'))['menu'], Menu.dariJson);

  static Future<void> aturTersedia(int idMenu, bool tersedia) =>
      _kirim('/penjual/menu/$idMenu/tersedia', {'tersedia': tersedia});

  static Future<void> gantiFoto(int idMenu, String lokasiFile) => _unggah('/penjual/menu/$idMenu/foto', 'foto', lokasiFile);

  static Future<void> aturStok(int idMenu, int? stok) => _kirim('/penjual/menu/$idMenu/stok', {'stok': stok});

  static Future<List<Pesanan>> pengembalian() async =>
      daftar((await _ambil('/penjual/pengembalian'))['pesanan'], Pesanan.dariJson);

  static Future<void> kembalikanUang(int id, String cara, String catatan) =>
      _kirim('/penjual/pesanan/$id/kembalikan', {'cara': cara, 'catatan': catatan.isEmpty ? null : catatan});

  static Future<Laporan> laporan(DateTime dari, DateTime sampai) async =>
      Laporan.dariJson(await _ambil('/penjual/laporan?dari=${_tanggal(dari)}&sampai=${_tanggal(sampai)}'));

  // Bagian dalam
  static String _tanggal(DateTime t) => t.toIso8601String().substring(0, 10);

  static Pesanan _pesanan(Map<String, dynamic> j) => Pesanan.dariJson(j['pesanan'] as Map<String, dynamic>);

  static Future<Map<String, dynamic>> _ambil(String jalur) =>
      _jalankan(() => http.get(_alamat(jalur), headers: kepala));

  static Future<Map<String, dynamic>> _kirim(String jalur, Map<String, dynamic> isi) => _jalankan(
        () => http.post(
          _alamat(jalur),
          headers: {...kepala, 'Content-Type': 'application/json'},
          body: jsonEncode(isi),
        ),
      );

  static Future<Map<String, dynamic>> _jalankan(
    Future<http.Response> Function() kirim, {
    int detik = 20,
  }) async {
    final http.Response r;
    try {
      r = await kirim().timeout(Duration(seconds: detik));
    } catch (_) {
      throw GalatApi('Tidak tersambung ke server. Periksa Wi-Fi dan alamat server.');
    }

    Map<String, dynamic> isi;
    try {
      isi = jsonDecode(r.body) as Map<String, dynamic>;
    } catch (_) {
      throw GalatApi('Jawaban server tidak dikenali. Periksa lagi alamat server.');
    }

    if (r.statusCode >= 200 && r.statusCode < 300) return isi;

    if (r.statusCode == 401) {
      await Sesi.saya.hapus();
      throw GalatApi((isi['message'] as String?) ?? 'Sesi berakhir. Masuk lagi untuk melanjutkan.');
    }
    if (r.statusCode == 429) throw GalatApi('Terlalu banyak percobaan. Tunggu satu menit.');
    if (r.statusCode == 404) throw GalatApi('Data tidak ditemukan.');
    if (r.statusCode >= 500) throw GalatApi('Server sedang bermasalah. Coba lagi sebentar.');

    // Galat 422 berisi alasan yang jelas untuk tiap isian; ambil yang pertama.
    final galat = isi['errors'];
    if (galat is Map && galat.isNotEmpty) {
      throw GalatApi((galat.values.first as List).first as String);
    }
    throw GalatApi((isi['message'] as String?) ?? 'Permintaan tidak bisa diproses.');
  }
}
