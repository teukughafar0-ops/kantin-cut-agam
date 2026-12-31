<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Akun yang dinonaktifkan admin langsung keluar, termasuk dari HP yang sedang masuk. */
class AkunAktif
{
    public const PESAN = 'Akunmu dinonaktifkan admin kantin. Temui admin kalau ini keliru.';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->nonaktif) {
            return $next($request);
        }
        if ($request->is('api/*')) {
            $request->user()->tokens()->delete();

            return response()->json(['message' => self::PESAN], 401);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['message' => self::PESAN], 401)
            : redirect()->route('masuk')->withErrors(['email' => self::PESAN]);
    }
}
