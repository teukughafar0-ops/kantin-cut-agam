<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pengguna dengan kata sandi sementara harus menggantinya sebelum memakai aplikasi. */
class WajibGantiSandi
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->harus_ganti_sandi) {
            abort_if($request->is('api/*') || $request->expectsJson(), 403, 'Ganti dulu kata sandi sementaramu.');

            return redirect()->route('sandi');
        }

        return $next($request);
    }
}
