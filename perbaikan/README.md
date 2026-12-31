# Kantin Cut Agam

Aplikasi pemesanan kantin kampus. Mahasiswa memesan dari HP dan mendapat nomor antrean, penjual menyiapkan pesanan, dan admin mengawasi.

| Folder | Isi |
| --- | --- |
| `flutter` | Aplikasi HP Android untuk mahasiswa dan penjual (Flutter) |
| `web` | Server, API, dan tampilan web untuk mahasiswa, penjual, dan admin (Laravel 12, MySQL) |
| `dokumen` | Video demo versi web dan tabel 396 kasus uji black box dan white box |

## Menjalankan server

Perlu PHP 8.2 atau lebih baru, MySQL, dan Composer.

```
cd web
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=0.0.0.0
```

Kalau perintah migrate bertanya apakah database `kantin_kampus` mau dibuat, jawab `yes`. Setelah itu buka `http://localhost:8000`. Penjelasan lengkap ada di `web/PANDUAN.md`.

| Akun contoh | Email | Kata sandi |
| --- | --- | --- |
| Mahasiswa | mahasiswa@kantin.test | password |
| Penjual | penjual@kantin.test | password |
| Admin | admin@kantin.test | password |

## Aplikasi HP

[Unduh APK di halaman Releases](../../releases/latest). APK dibangun otomatis oleh GitHub dengan Flutter 3.35.7.

Aplikasinya butuh server yang menyala. HP dan laptop harus di Wi-Fi yang sama, lalu isi alamat laptop di bagian bawah halaman masuk. Langkahnya ada di `flutter/PANDUAN.md`.

## Pengujian

Setiap perubahan diuji otomatis di GitHub: 396 kasus uji web dengan MySQL, tes Flutter, dan pemakaian APK di HP Android tiruan yang tersambung ke server Laravel. Hasil dan gambarnya ada di cabang [catatan](../../tree/catatan).

Menjalankan uji web di laptop:

```
cd web
php vendor/bin/phpunit
```
