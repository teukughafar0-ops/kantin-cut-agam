<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Keadaan yang diminta tombol nyala/mati. Tombol mengirim tujuannya, bukan sekadar "balik",
     * supaya halaman yang sudah lama terbuka tidak melakukan kebalikan dari tulisan tombolnya.
     */
    protected function tujuan(Request $request, bool $kini): bool
    {
        return $request->has('jadi') ? $request->boolean('jadi') : ! $kini;
    }
}
