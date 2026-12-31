<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            // true: dibayar lewat Midtrans dan diperiksa otomatis. false: bukti diperiksa penjual.
            $table->boolean('otomatis')->default(false)->after('metode');
            $table->string('midtrans_id', 60)->nullable()->unique()->after('otomatis');
            $table->string('midtrans_qr')->nullable()->after('midtrans_id');
            // Sidik gambar bukti, untuk menolak bukti yang dipakai ulang.
            $table->char('sidik_bukti', 64)->nullable()->index()->after('bukti_bayar');
            $table->timestamp('siap_pada')->nullable();
            $table->boolean('tidak_diambil')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn(['otomatis', 'midtrans_id', 'midtrans_qr', 'sidik_bukti', 'siap_pada', 'tidak_diambil']);
        });
    }
};
