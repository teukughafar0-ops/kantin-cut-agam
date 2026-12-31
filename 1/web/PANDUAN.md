# Kantin Cut Agam (ZSF14)

Aplikasi pemesanan kantin berbasis web mobile. Laravel 12 dan MySQL. Butuh PHP 8.2 atau lebih baru.
Folder `vendor` sudah disertakan, jadi tidak perlu `composer install`.

## Menjalankan di Laragon

1. Salin folder `web` ke `C:\laragon\www`, lalu ganti namanya menjadi `kantin-kampus`.
2. Buka Laragon, tekan Start All, lalu tekan Terminal.
3. Ketik `cd C:\laragon\www\kantin-kampus`
4. Ketik `php artisan migrate --seed`. Saat ditanya apakah database dibuat, pilih Yes lalu Enter.
5. Ketik `php artisan serve`, lalu buka http://127.0.0.1:8000

Kalau MySQL di laptop memakai kata sandi, isi `DB_PASSWORD` di file `.env`.

## Membuka dari HP

HP dan laptop harus di Wi-Fi yang sama. Jalankan `php artisan serve --host=0.0.0.0`.
Ketik `ipconfig` di CMD, lihat IPv4 Address, lalu buka `http://ALAMAT-IPV4:8000` di HP.

## Akun contoh (kata sandi semuanya: password)

| Peran | Email |
|---|---|
| Mahasiswa | mahasiswa@kantin.test |
| Penjual | penjual@kantin.test |
| Admin | admin@kantin.test |

Ganti kata sandi ini sebelum aplikasi dipakai sungguhan, dan ubah `APP_DEBUG` menjadi `false`.

## Alur pesanan

Menunggu, Disiapkan, Siap diambil, Selesai. Nomor antrean mulai dari 1 setiap hari.

- Tunai: dibayar saat pesanan diambil.
- QRIS otomatis: aktif kalau `MIDTRANS_SERVER_KEY` diisi. Kode QR dibuat per pesanan dan pembayarannya diperiksa langsung ke Midtrans.
- QRIS manual: dipakai kalau kunci itu kosong. Mahasiswa mengirim bukti dan penjual memeriksanya. Gambar bukti yang sama persis ditolak untuk pesanan lain.

## Menyalakan QRIS otomatis

1. Daftar di https://dashboard.midtrans.com dan pilih mode Sandbox (uang percobaan).
2. Salin Server Key dari menu Settings, Access Keys.
3. Isi `MIDTRANS_SERVER_KEY` di `.env`, lalu jalankan ulang server.
4. Setelah server online, isi Payment Notification URL di Midtrans: `https://ALAMAT/api/midtrans/notifikasi`

Untuk uang sungguhan, ganti dengan kunci Production dan ubah `MIDTRANS_PRODUCTION` menjadi `true`.

## Aturan pesanan tunai

- Paling banyak 2 pesanan tunai berjalan untuk satu mahasiswa.
- Setelah 30 menit siap, penjual bisa menandai pesanan "Tidak diambil".
- Setelah 2 kali tidak diambil dalam 30 hari, mahasiswa hanya bisa memesan dengan QRIS.

Angkanya bisa diubah di `config/kantin.php`.

## Penilaian, promo, dan perkiraan waktu

- Mahasiswa bisa memberi 1 sampai 5 bintang sekali untuk tiap pesanan yang sudah diambil. Penjual bisa membalas, dan admin bisa menyembunyikan ulasan kasar. Ulasan tersembunyi tidak ikut dihitung.
- Foto menu diganti dari halaman Menu milik penjual, tekan Ganti foto. Foto dari kamera HP dipotong persegi dan diperkecil otomatis.
- Halaman penjual berbunyi setiap ada pesanan baru. Tekan tombol lonceng di halaman Pesanan sekali, karena peramban baru mengizinkan bunyi setelah layar disentuh.
- Admin bisa menonaktifkan akun mahasiswa di halaman Pengguna. Akun itu langsung keluar dari web dan HP.
- Harga boleh diketik 14000 atau 14.000.
- Promo dibuat penjual di Beranda, Kelola promo. Bisa berupa rupiah atau persen, dengan belanja minimal, masa berlaku, kuota, dan sekali pakai. Potongannya ditanggung kantin.
- Perkiraan siap = rata-rata lama menyiapkan pesanan + 2 menit untuk tiap antrean. Lama masak diatur di halaman Kantin.
- Menu terlaris dihitung dari pesanan selesai dalam 30 hari terakhir.

## Stok dan pilihan menu

- Stok diisi di menu penjual. Kosong berarti tanpa batas. Stok berkurang saat dipesan dan kembali kalau pesanan batal sebelum disiapkan.
- Satu mahasiswa paling banyak punya 2 pesanan QRIS yang belum dibayar, supaya stok tidak tertahan. Batasnya di `config/kantin.php`.
- Pilihan (level pedas, tambahan, ukuran) dibuat di halaman Ubah menu. "Wajib satu" untuk level, "Boleh beberapa" untuk tambahan. Tiap pilihan bisa menambah harga.

## Jam buka

Diatur di halaman Kantin milik penjual. Kalau jadwal dinyalakan, kantin buka dan tutup sendiri. Tombol "Tutup sementara" tetap bisa dipakai kapan saja. Pada data contoh, jadwalnya belum dinyalakan.

## Pengembalian uang

Pesanan yang batal setelah dibayar masuk ke tab "Kembalikan uang" milik penjual. Aplikasi mencatat cara, waktu, dan catatannya, dan mahasiswa melihat statusnya. Uangnya tetap dikirim penjual sendiri, aplikasi tidak memindahkan uang.

## Lupa kata sandi

1. Pengguna menekan "Lupa kata sandi?" dan mengisi email.
2. Permintaannya muncul di menu Pengguna milik admin. Cocokkan dengan kartu mahasiswa.
3. Admin menekan "Reset sandi" dan memberikan kata sandi sementara. Pengguna wajib menggantinya setelah masuk.

Kalau admin sendiri yang lupa, jalankan `php artisan kantin:sandi admin@kantin.test` di terminal.

## Tabel database

- `users`: akun mahasiswa, penjual, dan admin
- `permintaan_sandi`: permintaan kata sandi baru yang menunggu admin
- `kios`: data kantin (nama, jam, QRIS). Isinya satu baris
- `kios_jadwal`: jam buka tiap hari
- `menu`: menu kantin, termasuk stok
- `menu_grup` dan `menu_pilihan`: level pedas, tambahan, dan pilihan lain
- `pesanan`: satu pesanan mahasiswa, berisi nomor antrean, status, pembayaran, dan pengembalian uang
- `promo`: potongan harga
- `ulasan`: penilaian pembeli dan balasan penjual
- `favorit`: menu yang disukai mahasiswa
- `pesanan_item`: isi pesanan, dengan nama, pilihan, dan harga saat dipesan

## Letak kode

- Rute: `routes/web.php`
- Logika: `app/Http/Controllers`
- Model: `app/Models`
- Tampilan: `resources/views`
- Gaya tampilan: `public/css/app.css`

## API untuk aplikasi Flutter

Alamatnya ada di `routes/api.php`, semuanya diawali `/api`. Masuk lewat `POST /api/masuk`, lalu kirim tokennya di header `Authorization: Bearer TOKEN`. Token dibuat dengan Laravel Sanctum.
Supaya HP bisa tersambung, jalankan server dengan `php artisan serve --host=0.0.0.0`.
Aturan pesanan ada di `app/Support/LayananPesanan.php` dan dipakai bersama oleh web dan API.

## Menjalankan pengujian

Di dalam folder ini, jalankan:

```
php vendor/bin/phpunit
```

Hasil yang benar: baris terakhir bertuliskan `OK (396 tests, ...)`. Uji memakai database sendiri bernama `kantin_uji` yang dibuat otomatis, jadi data aplikasi tidak tersentuh. MySQL harus menyala.

- `tests/BlackBox`: menguji dari sisi pengguna, tanpa melihat isi kode
- `tests/WhiteBox`: menguji jalur di dalam kode

Untuk satu jenis saja: `php vendor/bin/phpunit --testsuite BlackBox` atau `--testsuite WhiteBox`.
