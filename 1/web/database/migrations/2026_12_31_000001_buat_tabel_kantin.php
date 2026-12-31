<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('nim', 30)->nullable()->unique();
            $table->string('email', 150)->unique();
            $table->string('password');
            $table->enum('peran', ['mahasiswa', 'penjual', 'admin'])->default('mahasiswa');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('kios', function (Blueprint $table) {
            $table->id();
            // Satu akun penjual mengelola satu kios.
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nama', 60);
            // Huruf di depan nomor antrean, contoh: A pada A-007.
            $table->string('kode', 2)->unique();
            $table->string('deskripsi', 150)->nullable();
            $table->string('lokasi', 80)->nullable();
            $table->string('warna', 10)->default('biru');
            $table->string('qris')->nullable();
            $table->boolean('buka')->default(true);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('menu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kios_id')->constrained('kios')->cascadeOnDelete();
            $table->string('nama', 80);
            $table->enum('kategori', ['makanan', 'minuman', 'camilan']);
            $table->unsignedInteger('harga');
            $table->string('deskripsi', 150)->nullable();
            $table->string('foto')->nullable();
            $table->boolean('tersedia')->default(true);
            $table->timestamps();
        });

        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kios_id')->constrained('kios')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedInteger('nomor');
            $table->enum('status', ['menunggu', 'diproses', 'siap', 'selesai', 'batal'])->default('menunggu');
            $table->enum('metode', ['tunai', 'qris']);
            $table->enum('status_bayar', ['belum', 'diperiksa', 'lunas'])->default('belum');
            $table->string('bukti_bayar')->nullable();
            $table->unsignedInteger('total');
            $table->string('catatan', 200)->nullable();
            $table->string('alasan_batal', 150)->nullable();
            $table->timestamps();

            // Nomor antrean mulai lagi dari 1 setiap hari untuk tiap kios.
            $table->unique(['kios_id', 'tanggal', 'nomor']);
            $table->index(['kios_id', 'status']);
        });

        Schema::create('pesanan_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('menu_id')->nullable()->constrained('menu')->nullOnDelete();
            // Nama dan harga disalin supaya riwayat tidak berubah saat menu diedit.
            $table->string('nama_menu', 80);
            $table->unsignedInteger('harga');
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('subtotal');
        });
    }

    public function down(): void
    {
        foreach (['pesanan_item', 'pesanan', 'menu', 'kios', 'users'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
