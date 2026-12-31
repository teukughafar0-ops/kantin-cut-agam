<?php

use App\Http\Controllers\Api\AkunController;
use App\Http\Controllers\Api\MahasiswaController;
use App\Http\Controllers\Api\PembayaranController;
use App\Http\Controllers\Api\PenjualController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PesananController;
use Illuminate\Support\Facades\Route;

// Semua alamat di file ini diawali /api, contoh: POST /api/masuk
Route::middleware('throttle:masuk')->group(function () {
    Route::post('/masuk', [AkunController::class, 'masuk']);
    Route::post('/lupa-sandi', [AkunController::class, 'lupaSandi']);
    Route::post('/daftar', [AkunController::class, 'daftar']);
});

// Dipanggil Midtrans saat ada pembayaran. Isinya tidak dipercaya; status ditanyakan ulang ke Midtrans.
Route::post('/midtrans/notifikasi', [PembayaranController::class, 'notifikasi'])->middleware('throttle:120,1');

Route::middleware(['auth:sanctum', 'aktif'])->group(function () {
    Route::get('/saya', [AkunController::class, 'saya']);
    Route::post('/sandi', [AkunController::class, 'gantiSandi'])->middleware('throttle:6,1');
    Route::post('/keluar', [AkunController::class, 'keluar']);
    Route::get('/pesanan/{pesanan}/bukti', [PesananController::class, 'lihatBukti']);

    Route::middleware(['sandi', 'peran:mahasiswa'])->group(function () {
        Route::get('/akun', [MahasiswaController::class, 'akun']);
        Route::post('/akun', [MahasiswaController::class, 'ubahAkun']);
        Route::get('/kios', [MahasiswaController::class, 'kios']);
        Route::post('/kios/{kios}/pesan', [MahasiswaController::class, 'pesan']);
        Route::get('/kios/{kios}/ulasan', [MahasiswaController::class, 'ulasan']);
        Route::post('/favorit/{menu}', [MahasiswaController::class, 'favorit']);
        Route::post('/pesanan/{pesanan}/ulas', [MahasiswaController::class, 'ulas']);
        Route::get('/pesanan', [MahasiswaController::class, 'pesanan']);
        Route::get('/pesanan/pantau', [MahasiswaController::class, 'pantau']);
        Route::get('/pesanan/{pesanan}', [MahasiswaController::class, 'detail']);
        Route::post('/pesanan/{pesanan}/bukti', [MahasiswaController::class, 'bukti']);
        Route::post('/pesanan/{pesanan}/batal', [MahasiswaController::class, 'batal']);
    });

    Route::middleware(['sandi', 'peran:penjual'])->prefix('penjual')->group(function () {
        Route::get('/beranda', [PenjualController::class, 'beranda']);
        Route::get('/ulasan', [PenjualController::class, 'ulasan']);
        Route::post('/ulasan/{ulasan}', [PenjualController::class, 'balas']);
        Route::get('/promo', [PenjualController::class, 'promo']);
        Route::post('/promo/{promo}', [PenjualController::class, 'aturPromo']);
        Route::get('/antrean', [PenjualController::class, 'antrean']);
        Route::post('/pesanan/{pesanan}', [PenjualController::class, 'aksi']);
        Route::get('/pengembalian', [PenjualController::class, 'pengembalian']);
        Route::post('/pesanan/{pesanan}/kembalikan', [PenjualController::class, 'kembalikan']);
        Route::get('/menu', [PenjualController::class, 'menu']);
        Route::post('/menu/{menu}/tersedia', [PenjualController::class, 'tersedia']);
        Route::post('/menu/{menu}/foto', [PenjualController::class, 'fotoMenu']);
        Route::post('/menu/{menu}/stok', [PenjualController::class, 'stok']);
        Route::post('/buka', [PenjualController::class, 'buka']);
        Route::get('/laporan', [LaporanController::class, 'api']);
    });
});
