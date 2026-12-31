<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekPeran
{
    public function handle(Request $request, Closure $next, string $peran): Response
    {
        $user = $request->user();

        if ($user->peran !== $peran) {
            abort_if($request->is('api/*'), 403, 'Akun ini tidak punya akses ke bagian itu.');

            return redirect($user->beranda());
        }

        abort_if($peran === 'penjual' && ! $user->kios, 403, 'Akun penjual ini belum punya kios.');

        return $next($request);
    }
}
