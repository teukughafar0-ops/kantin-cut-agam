<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AkunController extends Controller
{
    public function index(Request $request)
    {
        return view('mahasiswa.akun', ['ringkas' => self::ringkas($request->user())]);
    }

    /** NIM dan email tidak bisa diubah sendiri, karena dipakai untuk mengenali pembeli. */
    public function ubah(Request $request)
    {
        $request->user()->update($request->validate(['nama' => ['required', 'string', 'max:100']]));

        return back()->with('info', 'Nama disimpan.');
    }

    /** @return array{pesanan: int, belanja: int, hemat: int, andalan: ?string} */
    public static function ringkas(User $user): array
    {
        $selesai = $user->pesanan()->where('status', 'selesai');

        return [
            'pesanan' => (clone $selesai)->count(),
            'belanja' => (int) (clone $selesai)->sum('total'),
            'hemat' => (int) (clone $selesai)->sum('diskon'),
            'andalan' => DB::table('pesanan_item')->join('pesanan', 'pesanan.id', '=', 'pesanan_item.pesanan_id')
                ->where('pesanan.user_id', $user->id)->where('pesanan.status', 'selesai')
                ->groupBy('nama_menu')->orderByRaw('SUM(jumlah) DESC')->orderBy('nama_menu')->value('nama_menu'),
        ];
    }
}
