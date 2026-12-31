<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Lupa kata sandi
        Schema::table('users', fn (Blueprint $t) => $t->boolean('harus_ganti_sandi')->default(false)->after('password'));
        Schema::create('permintaan_sandi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $t->timestamps();
        });

        // 2. Pengembalian uang
        Schema::table('pesanan', function (Blueprint $t) {
            $t->enum('pengembalian', ['perlu', 'selesai'])->nullable()->index();
            $t->enum('cara_pengembalian', ['tunai', 'transfer', 'tidak_masuk'])->nullable();
            $t->string('catatan_pengembalian', 150)->nullable();
            $t->timestamp('dikembalikan_pada')->nullable();
        });

        // 3. Stok. NULL berarti tanpa batas.
        Schema::table('menu', fn (Blueprint $t) => $t->unsignedInteger('stok')->nullable()->after('tersedia'));

        // 4. Pilihan menu, contoh grup "Level pedas" berisi pilihan "Level 1" dan "Level 2"
        Schema::create('menu_grup', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_id')->constrained('menu')->cascadeOnDelete();
            $t->string('nama', 40);
            // satu: wajib pilih satu. banyak: boleh pilih beberapa atau tidak sama sekali.
            $t->enum('jenis', ['satu', 'banyak']);
        });
        Schema::create('menu_pilihan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grup_id')->constrained('menu_grup')->cascadeOnDelete();
            $t->string('nama', 40);
            $t->unsignedInteger('harga')->default(0);
            $t->boolean('tersedia')->default(true);
        });
        Schema::table('pesanan_item', fn (Blueprint $t) => $t->string('opsi')->nullable()->after('nama_menu'));

        // 5. Jam buka
        Schema::table('kios', fn (Blueprint $t) => $t->boolean('ikut_jadwal')->default(false)->after('buka'));
        Schema::create('kios_jadwal', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kios_id')->constrained('kios')->cascadeOnDelete();
            $t->unsignedTinyInteger('hari'); // 1 Senin sampai 7 Minggu
            $t->time('buka');
            $t->time('tutup');
            $t->unique(['kios_id', 'hari']);
        });
    }

    public function down(): void
    {
        foreach (['kios_jadwal', 'menu_pilihan', 'menu_grup', 'permintaan_sandi'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
        Schema::table('kios', fn (Blueprint $t) => $t->dropColumn('ikut_jadwal'));
        Schema::table('pesanan_item', fn (Blueprint $t) => $t->dropColumn('opsi'));
        Schema::table('menu', fn (Blueprint $t) => $t->dropColumn('stok'));
        Schema::table('pesanan', fn (Blueprint $t) => $t->dropColumn(['pengembalian', 'cara_pengembalian', 'catatan_pengembalian', 'dikembalikan_pada']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('harus_ganti_sandi'));
    }
};
