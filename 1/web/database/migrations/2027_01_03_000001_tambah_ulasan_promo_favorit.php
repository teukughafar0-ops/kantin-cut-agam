<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kios', fn (Blueprint $t) => $t->unsignedSmallInteger('menit_masak')->default(10)->after('ikut_jadwal'));

        Schema::create('promo', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kios_id')->constrained('kios')->cascadeOnDelete();
            $t->string('kode', 15);
            $t->enum('jenis', ['persen', 'nominal']);
            $t->unsignedInteger('nilai');
            $t->unsignedInteger('maks_diskon')->nullable();
            $t->unsignedInteger('minimal');
            $t->date('mulai');
            $t->date('sampai');
            $t->unsignedInteger('kuota')->nullable();
            $t->boolean('sekali')->default(false);
            $t->boolean('aktif')->default(true);
            $t->timestamps();
            $t->unique(['kios_id', 'kode']);
        });

        Schema::table('pesanan', function (Blueprint $t) {
            $t->foreignId('promo_id')->nullable()->constrained('promo')->nullOnDelete();
            $t->string('promo_kode', 15)->nullable();
            $t->unsignedInteger('subtotal')->default(0);
            $t->unsignedInteger('diskon')->default(0);
            $t->timestamp('diproses_pada')->nullable();
            $t->timestamp('selesai_pada')->nullable();
        });
        DB::table('pesanan')->update(['subtotal' => DB::raw('total')]);

        // Kunci menyimpan menu dan pilihannya, dipakai untuk "Pesan lagi".
        Schema::table('pesanan_item', fn (Blueprint $t) => $t->string('kunci', 200)->nullable());

        Schema::create('ulasan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pesanan_id')->unique()->constrained('pesanan')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('kios_id')->constrained('kios')->cascadeOnDelete();
            $t->unsignedTinyInteger('bintang');
            $t->string('komentar', 300)->nullable();
            $t->string('balasan', 300)->nullable();
            $t->boolean('disembunyikan')->default(false);
            $t->timestamps();
            $t->index(['kios_id', 'disembunyikan']);
        });

        Schema::create('favorit', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('menu_id')->constrained('menu')->cascadeOnDelete();
            $t->primary(['user_id', 'menu_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorit');
        Schema::dropIfExists('ulasan');
        Schema::table('pesanan_item', fn (Blueprint $t) => $t->dropColumn('kunci'));
        Schema::table('pesanan', function (Blueprint $t) {
            $t->dropConstrainedForeignId('promo_id');
            $t->dropColumn(['promo_kode', 'subtotal', 'diskon', 'diproses_pada', 'selesai_pada']);
        });
        Schema::dropIfExists('promo');
        Schema::table('kios', fn (Blueprint $t) => $t->dropColumn('menit_masak'));
    }
};
