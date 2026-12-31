<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jam batal disimpan sendiri, supaya tidak ikut berubah saat pengembalian uang dicatat.
        Schema::table('pesanan', fn (Blueprint $t) => $t->timestamp('dibatalkan_pada')->nullable());
        DB::table('pesanan')->where('status', 'batal')->update(['dibatalkan_pada' => DB::raw('updated_at')]);

        // Menandai item yang benar-benar mengurangi stok, supaya pembatalan mengembalikan jumlah yang tepat.
        Schema::table('pesanan_item', fn (Blueprint $t) => $t->boolean('potong_stok')->default(true));
    }

    public function down(): void
    {
        Schema::table('pesanan', fn (Blueprint $t) => $t->dropColumn('dibatalkan_pada'));
        Schema::table('pesanan_item', fn (Blueprint $t) => $t->dropColumn('potong_stok'));
    }
};
