<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\SandiController;
use App\Http\Middleware\AkunAktif;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AkunController extends Controller
{
    public function masuk(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::firstWhere('email', $data['email']);

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }
        if ($user->nonaktif) {
            throw ValidationException::withMessages(['email' => AkunAktif::PESAN]);
        }
        if ($user->peran === 'admin') {
            throw ValidationException::withMessages(['email' => 'Akun admin dibuka lewat web, bukan lewat aplikasi ini.']);
        }

        return $this->denganToken($user);
    }

    public function daftar(Request $request)
    {
        return $this->denganToken(AuthController::buatAkun($request));
    }

    public function saya(Request $request)
    {
        return response()->json(['user' => self::bentuk($request->user())]);
    }

    public function gantiSandi(Request $request)
    {
        $data = $request->validate([
            'sandi_lama' => ['bail', 'required', 'string', 'current_password:sanctum'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:sandi_lama'],
        ]);
        $user = $request->user();
        $user->update(['password' => $data['password'], 'harus_ganti_sandi' => false]);
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return $this->saya($request);
    }

    public function lupaSandi(Request $request)
    {
        SandiController::catatPermintaan($request);

        return response()->json(['message' => SandiController::PESAN_LUPA]);
    }

    public function keluar(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sudah keluar.']);
    }

    private function denganToken(User $user)
    {
        return response()->json([
            'token' => $user->createToken('flutter')->plainTextToken,
            'user' => self::bentuk($user),
        ]);
    }

    public static function bentuk(User $user): array
    {
        return $user->only(['id', 'nama', 'nim', 'email', 'peran', 'harus_ganti_sandi']);
    }
}
