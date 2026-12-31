<?php

namespace App\Http\Controllers;

use App\Models\PermintaanSandi;
use App\Models\User;
use Illuminate\Http\Request;

class SandiController extends Controller
{
    // Jawabannya selalu sama, supaya orang lain tidak bisa menebak email siapa yang terdaftar.
    public const PESAN_LUPA = 'Kalau email itu terdaftar, permintaanmu sudah masuk ke admin. Temui admin kantin dan tunjukkan kartu mahasiswa untuk menerima kata sandi sementara.';

    public function formLupa()
    {
        return view('auth.lupa');
    }

    public function lupa(Request $request)
    {
        self::catatPermintaan($request);

        return redirect()->route('masuk')->with('info', self::PESAN_LUPA);
    }

    public static function catatPermintaan(Request $request): void
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $data['email'])->where('peran', '!=', 'admin')->first();

        if ($user) {
            PermintaanSandi::firstOrCreate(['user_id' => $user->id])->touch();
        }
    }

    public function form()
    {
        return view('auth.sandi');
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'sandi_lama' => ['bail', 'required', 'string', 'current_password:web'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:sandi_lama'],
        ]);

        $request->user()->update(['password' => $data['password'], 'harus_ganti_sandi' => false]);
        // Aplikasi di HP lain harus masuk ulang.
        $request->user()->tokens()->delete();
        $request->session()->regenerate();

        return redirect($request->user()->beranda())->with('info', 'Kata sandi diganti.');
    }
}
