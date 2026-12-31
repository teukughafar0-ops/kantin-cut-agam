import 'package:flutter/material.dart';

/// Ubah angka menjadi tulisan rupiah, contoh: 15000 menjadi Rp15.000.
String rupiah(int angka) {
  final teks = angka.toString().replaceAllMapped(
        RegExp(r'(\d)(?=(\d{3})+$)'),
        (m) => '${m[1]}.',
      );
  return 'Rp$teks';
}

class Pengguna {
  final String nama;
  final String? nim;
  final String email;
  final String peran;
  final bool harusGantiSandi;

  Pengguna.dariJson(Map<String, dynamic> j)
      : nama = j['nama'] as String,
        nim = j['nim'] as String?,
        email = j['email'] as String,
        peran = j['peran'] as String,
        harusGantiSandi = (j['harus_ganti_sandi'] as bool?) ?? false;
}

/// Ringkasan belanja mahasiswa di halaman Akun.
class RingkasAkun {
  final int pesanan;
  final int belanja;
  final int hemat;
  final String? andalan;

  RingkasAkun.dariJson(Map<String, dynamic> j)
      : pesanan = j['pesanan'] as int,
        belanja = j['belanja'] as int,
        hemat = j['hemat'] as int,
        andalan = j['andalan'] as String?;
}

class Pilihan {
  final int id;
  final String nama;
  final int harga;
  final bool tersedia;

  Pilihan.dariJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        nama = j['nama'] as String,
        harga = j['harga'] as int,
        tersedia = j['tersedia'] as bool;
}

/// Kelompok pilihan, contoh "Level pedas". Kalau [wajib], pembeli harus memilih tepat satu.
class GrupPilihan {
  final String nama;
  final bool wajib;
  final List<Pilihan> pilihan;

  GrupPilihan.dariJson(Map<String, dynamic> j)
      : nama = j['nama'] as String,
        wajib = j['jenis'] == 'satu',
        pilihan = daftar(j['pilihan'], Pilihan.dariJson);
}

class Promo {
  final int id;
  final String kode;
  final String judul;
  final String syarat;
  final bool persen;
  final int nilai;
  final int? maksDiskon;
  final int minimal;
  final bool aktif;
  final int terpakai;

  Promo.dariJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        kode = j['kode'] as String,
        judul = j['judul'] as String,
        syarat = j['syarat'] as String,
        persen = j['jenis'] == 'persen',
        nilai = j['nilai'] as int,
        maksDiskon = j['maks_diskon'] as int?,
        minimal = j['minimal'] as int,
        aktif = j['aktif'] as bool,
        terpakai = (j['terpakai'] as int?) ?? 0;

  /// Perkiraan potongan untuk ditampilkan. Potongan akhirnya dihitung server.
  int hitung(int subtotal) {
    if (subtotal < minimal) return 0;
    final diskon = persen ? subtotal * nilai ~/ 100 : nilai;
    final batas = maksDiskon;
    return batas != null && diskon > batas ? batas : diskon;
  }
}

class Ulasan {
  final int id;
  final String nama;
  final int bintang;
  final String? komentar;
  final String? balasan;
  final String waktu;

  Ulasan.dariJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        nama = j['nama'] as String,
        bintang = j['bintang'] as int,
        komentar = j['komentar'] as String?,
        balasan = j['balasan'] as String?,
        waktu = j['waktu'] as String;
}

class Beranda {
  final Kios kios;
  final int omzet;
  final int omzetLalu;
  final int selesai;
  final int menunggu;
  final int diproses;
  final int siap;
  final int perluDikembalikan;
  final int belumDibalas;
  final List<({String nama, int jumlah})> laris;
  final List<({String nama, int jumlah})> menipis;

  Beranda.dariJson(Map<String, dynamic> j)
      : kios = Kios.dariJson(j['kios'] as Map<String, dynamic>),
        omzet = j['omzet'] as int,
        omzetLalu = j['omzet_lalu'] as int,
        selesai = j['selesai'] as int,
        menunggu = j['menunggu'] as int,
        diproses = j['diproses'] as int,
        siap = j['siap'] as int,
        perluDikembalikan = j['perlu_dikembalikan'] as int,
        belumDibalas = j['belum_dibalas'] as int,
        laris = daftar(j['laris'], _pasangan),
        menipis = daftar(j['menipis'], _pasangan);

  static ({String nama, int jumlah}) _pasangan(Map<String, dynamic> j) =>
      (nama: j['nama'] as String, jumlah: j['jumlah'] as int);
}

class Menu {
  final int id;
  final String nama;
  final String kategori;
  final int harga;
  final String? deskripsi;
  final String? foto;

  /// Foto unggahan penjual, bukan gambar contoh bawaan.
  final bool fotoAsli;

  /// Bisa dipesan sekarang: sakelarnya menyala dan stoknya masih ada.
  final bool tersedia;
  final bool sakelar;

  /// null berarti tanpa batas.
  final int? stok;
  final List<GrupPilihan> grup;
  final int terjual;
  final bool favorit;

  Menu.dariJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        nama = j['nama'] as String,
        kategori = j['kategori'] as String,
        harga = j['harga'] as int,
        deskripsi = j['deskripsi'] as String?,
        foto = j['foto'] as String?,
        fotoAsli = (j['foto_asli'] as bool?) ?? false,
        tersedia = j['tersedia'] as bool,
        sakelar = (j['sakelar'] as bool?) ?? true,
        stok = j['stok'] as int?,
        grup = daftar(j['grup'], GrupPilihan.dariJson),
        terjual = (j['terjual'] as int?) ?? 0,
        favorit = (j['favorit'] as bool?) ?? false;
}

class Kios {
  final int id;
  final String nama;
  final String kode;
  final String? deskripsi;
  final String? lokasi;
  final Color warna;
  final bool buka;
  final bool sakelar;
  final String keteranganBuka;
  final bool terimaQris;
  final int antrean;
  final double? rating;
  final int jumlahUlasan;

  /// Perkiraan menit sampai pesanan baru siap.
  final int estimasi;
  final List<Promo> promo;
  final List<Menu> menu;

  Kios.dariJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        nama = j['nama'] as String,
        kode = (j['kode'] as String?) ?? '',
        deskripsi = j['deskripsi'] as String?,
        lokasi = j['lokasi'] as String?,
        warna = Color(int.parse('FF${(j['warna'] as String).substring(1)}', radix: 16)),
        buka = j['buka'] as bool,
        sakelar = (j['sakelar'] as bool?) ?? true,
        keteranganBuka = (j['keterangan_buka'] as String?) ?? '',
        terimaQris = (j['terima_qris'] as bool?) ?? false,
        antrean = (j['antrean'] as int?) ?? 0,
        rating = (j['rating'] as num?)?.toDouble(),
        jumlahUlasan = (j['jumlah_ulasan'] as int?) ?? 0,
        estimasi = (j['estimasi'] as int?) ?? 0,
        promo = daftar(j['promo'], Promo.dariJson),
        menu = daftar(j['menu'], Menu.dariJson);
}

class ItemPesanan {
  final String nama;
  final String? opsi;
  final String? kunci;
  final int jumlah;
  final int subtotal;

  ItemPesanan.dariJson(Map<String, dynamic> j)
      : nama = j['nama_menu'] as String,
        opsi = j['opsi'] as String?,
        kunci = j['kunci'] as String?,
        jumlah = j['jumlah'] as int,
        subtotal = j['subtotal'] as int;
}

class Pesanan {
  final int id;
  final String antrean;
  final String status;
  final String labelStatus;
  final String metode;
  final String statusBayar;
  final String labelBayar;
  final int subtotal;
  final int diskon;
  final String? promo;
  final int total;

  /// Contoh "12.35", atau null kalau tidak ada perkiraan.
  final String? perkiraanSiap;
  final List<({String nama, String? jam})> linimasa;
  final bool bisaDiulas;
  final int? bintang;
  final String? catatan;
  final String? alasan;
  final int diDepan;
  final bool bisaBatal;
  final bool bisaDimasak;
  final bool adaBukti;

  /// null, 'perlu', atau 'selesai'.
  final String? pengembalian;
  final String? labelPengembalian;

  /// true: QRIS diperiksa otomatis. false: pembeli mengirim bukti.
  final bool otomatis;
  final String? qris;
  final bool bisaTidakDiambil;
  final String waktu;
  final String? pembeli;
  final Kios kios;
  final List<ItemPesanan> item;

  Pesanan.dariJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        antrean = j['antrean'] as String,
        status = j['status'] as String,
        labelStatus = j['label_status'] as String,
        metode = j['metode'] as String,
        statusBayar = j['status_bayar'] as String,
        labelBayar = j['label_bayar'] as String,
        subtotal = j['subtotal'] as int,
        diskon = j['diskon'] as int,
        promo = j['promo'] as String?,
        total = j['total'] as int,
        perkiraanSiap = j['perkiraan_siap'] as String?,
        linimasa = daftar(
          j['linimasa'],
          (l) => (nama: l['nama'] as String, jam: l['jam'] as String?),
        ),
        bisaDiulas = j['bisa_diulas'] as bool,
        bintang = j['bintang'] as int?,
        catatan = j['catatan'] as String?,
        alasan = j['alasan'] as String?,
        diDepan = j['di_depan'] as int,
        bisaBatal = j['bisa_batal'] as bool,
        bisaDimasak = j['bisa_dimasak'] as bool,
        adaBukti = j['ada_bukti'] as bool,
        pengembalian = j['pengembalian'] as String?,
        labelPengembalian = j['label_pengembalian'] as String?,
        otomatis = j['otomatis'] as bool,
        qris = j['qris'] as String?,
        bisaTidakDiambil = j['tidak_diambil'] as bool,
        waktu = j['waktu'] as String,
        pembeli = j['pembeli'] as String?,
        kios = Kios.dariJson(j['kios'] as Map<String, dynamic>),
        item = daftar(j['item'], ItemPesanan.dariJson);

  bool get masihJalan => status == 'menunggu' || status == 'diproses' || status == 'siap';

  bool get perluBayar => status == 'menunggu' && metode == 'qris' && statusBayar == 'belum';
}

class Laporan {
  final int omzet;
  final int pesanan;
  final int tunai;
  final int qris;
  final int diskon;
  final List<({int jam, int pesanan})> jam;
  final int tidakDiambil;
  final int nilaiTidakDiambil;
  final List<({String tanggal, int omzet})> harian;
  final List<({String nama, int terjual})> terlaris;

  Laporan.dariJson(Map<String, dynamic> j)
      : omzet = j['omzet'] as int,
        pesanan = j['pesanan'] as int,
        tunai = j['tunai'] as int,
        qris = j['qris'] as int,
        diskon = j['diskon'] as int,
        jam = daftar(j['jam'], (h) => (jam: h['jam'] as int, pesanan: h['pesanan'] as int)),
        tidakDiambil = j['tidak_diambil'] as int,
        nilaiTidakDiambil = j['nilai_tidak_diambil'] as int,
        harian = daftar(
          j['harian'],
          (h) => (tanggal: h['tanggal'] as String, omzet: h['omzet'] as int),
        ),
        terlaris = daftar(
          j['terlaris'],
          (t) => (nama: t['nama'] as String, terjual: t['terjual'] as int),
        );
}

/// Ubah daftar JSON menjadi daftar objek. Menghasilkan daftar kosong kalau datanya tidak ada.
List<T> daftar<T>(dynamic json, T Function(Map<String, dynamic>) buat) {
  if (json == null) return <T>[];
  return (json as List).map((e) => buat(e as Map<String, dynamic>)).toList();
}
