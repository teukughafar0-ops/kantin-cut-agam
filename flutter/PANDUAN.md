# Kantin Cut Agam, aplikasi Flutter

Aplikasi HP untuk mahasiswa dan penjual. Datanya berasal dari server Laravel (folder `web`) lewat API.

## Menjalankan

1. Jalankan servernya dulu dari folder `web`: `php artisan serve --host=0.0.0.0`
2. Buka CMD di folder `flutter`.
3. Ketik `flutter create --org com.zsf14 .` (dengan titik di akhir). Ini membuat folder Android yang sesuai dengan versi Flutter di laptop. File yang sudah ada tidak ditimpa.
4. Ketik `flutter pub get`
5. Sambungkan HP dengan USB debugging aktif, lalu ketik `flutter run`

## Alamat server

Di halaman masuk, tekan alamat server di bagian bawah.

- HP asli: `http://IPV4-LAPTOP:8000`. IPv4 dilihat lewat `ipconfig` di CMD. HP dan laptop harus di Wi-Fi yang sama.
- Emulator Android: `http://10.0.2.2:8000`

## Membuat APK tanpa memasang Flutter

Berkas `.github/workflows/apk.yml` di folder utama membangun APK di komputer GitHub.

1. Unggah seluruh proyek ke GitHub dengan klik dua kali `UNGGAH-KE-GITHUB.bat`.
2. Buka tab Actions, pilih "Bangun APK", tunggu sampai tandanya hijau.
3. Unduh `kantin-cut-agam-apk` di bagian Artifacts.

Kalau Flutter ada di laptop: `flutter build apk --release`. Hasilnya di `build/app/outputs/flutter-apk/app-release.apk`.
APK ini memakai kunci uji bawaan Flutter. Untuk Play Store, buat kunci tanda tangan sendiri.

## Notifikasi

- Mahasiswa: HP berbunyi saat pesanan siap atau dibatalkan, juga saat aplikasi ditutup. Layanan latar memeriksa server tiap 10 detik dan berhenti sendiri setelah pesanan siap, paling lama 3 jam.
- Penjual: berbunyi saat ada pesanan baru, di semua tab, selama aplikasi terbuka.
- Beberapa merek HP mematikan aplikasi latar. Kalau notifikasi tidak muncul, matikan pembatasan baterai untuk aplikasi ini.

Setelah server memakai https, ubah `usesCleartextTraffic` menjadi `false` di `AndroidManifest.xml`.

## Isi aplikasi

- Mahasiswa: kategori, promo, menu terlaris, pesan lagi, favorit, penilaian, linimasa pesanan, cari menu, pilih level dan tambahan, keranjang, bayar tunai atau QRIS, nomor antrean, batal, status pengembalian uang, riwayat.
- Penjual: dasbor hari ini, balas ulasan, nyalakan atau hentikan promo, antrean pesanan, periksa bukti bayar, atur stok, ganti foto menu dari kamera atau galeri, tandai menu habis, catat pengembalian uang, buka atau tutup kantin, laporan.
- Semua: ganti kata sandi dan lupa kata sandi.
- Lewat web saja: tambah dan ubah menu beserta pilihannya, atur jam buka, buat promo, cetak struk, ganti gambar QRIS, dan semua pekerjaan admin.

## Letak kode

- `lib/layanan/api.dart`: semua hubungan ke server
- `lib/layanan/sesi.dart`: token masuk dan alamat server
- `lib/layanan/keranjang.dart`: isi keranjang
- `lib/model.dart`: bentuk data
- `lib/halaman`: tiap layar
- `lib/tampilan`: warna, huruf, dan komponen
