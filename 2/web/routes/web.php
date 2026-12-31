<?php

use App\Http\Controllers\AdminKiosController;
use App\Http\Controllers\AdminPenggunaController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\KantinController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PenjualController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PilihanController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\SandiController;
use App\Http\Controllers\UlasanController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'formMasuk'])->name('masuk');
    Route::post('/masuk', [AuthController::class, 'masuk'])->middleware('throttle:masuk');
    Route::get('/lupa-sandi', [SandiController::class, 'formLupa'])->name('lupa');
    Route::post('/lupa-sandi', [SandiController::class, 'lupa'])->middleware('throttle:masuk');
    Route::get('/daftar', [AuthController::class, 'formDaftar'])->name('daftar');
    Route::post('/daftar', [AuthController::class, 'daftar'])->middleware('throttle:masuk');
});

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::get('/sandi', [SandiController::class, 'form'])->name('sandi');
    Route::post('/sandi', [SandiController::class, 'simpan'])->middleware('throttle:6,1');
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('keluar');
    Route::get('/pesanan/{pesanan}/struk', [PesananController::class, 'struk'])->name('struk');
    Route::get('/pesanan/{pesanan}/bukti', [PesananController::class, 'lihatBukti'])->name('pesanan.bukti');

    // Mahasiswa
    Route::middleware(['sandi', 'peran:mahasiswa'])->group(function () {
        Route::get('/', [KantinController::class, 'index'])->name('kantin');
        Route::get('/pilih/{menu}', [KantinController::class, 'pilih'])->name('pilih');
        Route::get('/ulasan/{kios}', [KantinController::class, 'ulasan'])->name('ulasan');
        Route::get('/favorit', [KantinController::class, 'favorit'])->name('favorit');
        Route::post('/favorit/{menu}', [KantinController::class, 'ubahFavorit'])->name('favorit.ubah');
        Route::post('/pesanan/{pesanan}/ulas', [PesananController::class, 'ulas'])->name('pesanan.ulas');
        Route::post('/pesanan/{pesanan}/ulang', [PesananController::class, 'ulang'])->name('pesanan.ulang');
        Route::get('/akun', [AkunController::class, 'index'])->name('akun');
        Route::post('/akun', [AkunController::class, 'ubah']);

        Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang');
        Route::post('/keranjang', [KeranjangController::class, 'atur'])->name('keranjang.atur');

        Route::post('/pilih/{menu}', [KeranjangController::class, 'tambah'])->name('keranjang.tambah');

        Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan');
        Route::post('/pesan/{kios}', [PesananController::class, 'buat'])->name('pesanan.buat');
        Route::get('/pesanan/{pesanan}', [PesananController::class, 'detail'])->name('pesanan.detail');
        Route::get('/pesanan/{pesanan}/cek', [PesananController::class, 'cek'])->name('pesanan.cek');
        Route::post('/pesanan/{pesanan}/bukti', [PesananController::class, 'kirimBukti'])->name('pesanan.kirimBukti');
        Route::post('/pesanan/{pesanan}/batal', [PesananController::class, 'batal'])->name('pesanan.batal');
    });

    // Penjual
    Route::middleware(['sandi', 'peran:penjual'])->prefix('penjual')->name('penjual.')->group(function () {
        Route::get('/', [BerandaController::class, 'penjual'])->name('beranda');
        Route::get('/promo', [PromoController::class, 'index'])->name('promo');
        Route::post('/promo', [PromoController::class, 'simpan']);
        Route::post('/promo/{promo}/aktif', [PromoController::class, 'aktif'])->name('promo.aktif');
        Route::get('/ulasan', [UlasanController::class, 'penjual'])->name('ulasan');
        Route::post('/ulasan/{ulasan}', [UlasanController::class, 'balas'])->name('ulasan.balas');
        Route::get('/pesanan', [PenjualController::class, 'pesanan'])->name('pesanan');
        Route::get('/pesanan/cek', [PenjualController::class, 'cek'])->name('cek');
        Route::post('/pesanan/{pesanan}', [PenjualController::class, 'ubahStatus'])->name('ubahStatus');
        Route::post('/pesanan/{pesanan}/kembalikan', [PenjualController::class, 'kembalikan'])->name('kembalikan');
        Route::get('/kantin', [PenjualController::class, 'kios'])->name('kios');
        Route::post('/kantin', [PenjualController::class, 'simpanKios'])->name('kios.simpan');
        Route::post('/kantin/jadwal', [PenjualController::class, 'simpanJadwal'])->name('kios.jadwal');
        Route::post('/kantin/buka', [PenjualController::class, 'bukaTutup'])->name('kios.buka');

        Route::get('/menu', [MenuController::class, 'index'])->name('menu');
        Route::get('/menu/tambah', [MenuController::class, 'form'])->name('menu.tambah');
        Route::get('/menu/{menu}', [MenuController::class, 'form'])->name('menu.ubah');
        Route::post('/menu/{menu?}', [MenuController::class, 'simpan'])->name('menu.simpan');
        Route::post('/menu/{menu}/tersedia', [MenuController::class, 'tersedia'])->name('menu.tersedia');
        Route::post('/menu/{menu}/foto', [MenuController::class, 'foto'])->name('menu.foto');
        Route::post('/menu/{menu}/stok', [MenuController::class, 'stok'])->name('menu.stok');
        Route::post('/menu/{menu}/grup', [PilihanController::class, 'tambahGrup'])->name('grup.tambah');
        Route::delete('/grup/{grup}', [PilihanController::class, 'hapusGrup'])->name('grup.hapus');
        Route::post('/grup/{grup}/pilihan', [PilihanController::class, 'tambahPilihan'])->name('pilihan.tambah');
        Route::post('/pilihan/{pilihan}/tersedia', [PilihanController::class, 'tersedia'])->name('pilihan.tersedia');
        Route::delete('/pilihan/{pilihan}', [PilihanController::class, 'hapusPilihan'])->name('pilihan.hapus');
        Route::delete('/menu/{menu}', [MenuController::class, 'hapus'])->name('menu.hapus');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/unduh', [LaporanController::class, 'unduh'])->name('laporan.unduh');
    });

    // Admin
    Route::middleware(['sandi', 'peran:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [BerandaController::class, 'admin'])->name('beranda');
        Route::get('/ulasan', [UlasanController::class, 'admin'])->name('ulasan');
        Route::post('/ulasan/{ulasan}', [UlasanController::class, 'sembunyikan'])->name('ulasan.sembunyikan');
        Route::get('/kantin', [AdminKiosController::class, 'form'])->name('kios');
        Route::post('/kantin', [AdminKiosController::class, 'simpan'])->name('kios.simpan');
        Route::get('/pengguna', [AdminPenggunaController::class, 'index'])->name('pengguna');
        Route::post('/pengguna/{user}/sandi', [AdminPenggunaController::class, 'resetSandi'])->name('pengguna.sandi');
        Route::post('/pengguna/{user}/aktif', [AdminPenggunaController::class, 'ubahAktif'])->name('pengguna.aktif');
        Route::view('/akun', 'admin.akun')->name('akun');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/unduh', [LaporanController::class, 'unduh'])->name('laporan.unduh');
    });
});
