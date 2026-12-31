<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AkunAktif;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function formMasuk()
    {
        return view('auth.masuk');
    }

    public function masuk(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($data, true)) {
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }

        if ($request->user()->nonaktif) {
            Auth::logout();

            return back()->withErrors(['email' => AkunAktif::PESAN])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect($request->user()->beranda());
    }

    public function formDaftar()
    {
        return view('auth.daftar');
    }

    public function daftar(Request $request)
    {
        $user = self::buatAkun($request);
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('kantin');
    }

    /** Dipakai juga oleh API. Peran ditentukan di sini, tidak pernah diambil dari formulir. */
    public static function buatAkun(Request $request): User
    {
        $aturan = [
            'nama' => ['required', 'string', 'max:100'],
            'nim' => ['required', 'string', 'max:30', 'alpha_num', 'unique:users,nim'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        try {
            return User::create($request->validate($aturan) + ['peran' => 'mahasiswa']);
        } catch (UniqueConstraintViolationException) {
            // Tombol daftar tertekan dua kali: yang kedua kalah cepat, lalu ditolak pemeriksaan biasa.
            $request->validate($aturan);

            throw ValidationException::withMessages(['email' => 'Pendaftaran belum berhasil. Coba lagi.']);
        }
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('masuk');
    }
}
