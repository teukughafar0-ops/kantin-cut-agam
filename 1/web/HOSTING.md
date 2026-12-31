# Memasang server di hosting (cPanel)

Butuh PHP 8.2 atau lebih baru, MySQL, dan HTTPS. Hindari hosting gratis yang memasang pemeriksaan browser, karena aplikasi HP tidak bisa melewatinya.

1. **Buat database.** Di cPanel buka MySQL Databases. Buat database dan pengguna, lalu beri pengguna itu All Privileges.
2. **Isi database.** Buka phpMyAdmin, pilih database tadi, tekan Import, pilih `database/hosting.sql` dari komputer.
3. **Unggah aplikasi.** Jadikan isi folder `web` satu ZIP, unggah lewat File Manager, lalu ekstrak. Letakkan isinya di `public_html`, termasuk file `.env` dan `.htaccess`. Nyalakan Show Hidden Files supaya keduanya terlihat.
4. **Atur `.env`:**

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://alamat-bos.com
DB_HOST=localhost
DB_DATABASE=nama_database
DB_USERNAME=nama_pengguna
DB_PASSWORD=kata_sandi
```

5. **Ganti APP_KEY** dengan kunci baru: jalankan `php artisan key:generate` di laptop, lalu salin barisnya ke `.env` hosting.
6. **Uji keamanan.** Buka `https://alamat-bos.com/.env`. Hasil yang benar: halaman tidak ditemukan. Kalau isinya terlihat, matikan situsnya dan ganti semua kata sandi.
7. **Masuk sebagai admin** (`admin@kantin.test`, kata sandi `password`), lalu langsung ganti kata sandinya di menu Akun.

`hosting.sql` hanya berisi akun admin, tanpa data contoh. Setelah masuk sebagai admin, buka menu Kantin dan isi data kantin beserta akun penjualnya.
