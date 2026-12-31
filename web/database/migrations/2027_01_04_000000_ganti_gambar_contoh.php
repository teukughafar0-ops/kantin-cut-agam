<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Gambar contoh bawaan berganti dari .png ke .jpg. Foto unggahan penjual tidak disentuh. */
return new class extends Migration
{
    public function up(): void
    {
        $this->ganti('.png', '.jpg');
    }

    public function down(): void
    {
        $this->ganti('.jpg', '.png');
    }

    private function ganti(string $dari, string $ke): void
    {
        DB::table('menu')->where('foto', 'like', 'img/menu/%'.$dari)->update(['foto' => DB::raw("REPLACE(foto, '$dari', '$ke')")]);
    }
};
