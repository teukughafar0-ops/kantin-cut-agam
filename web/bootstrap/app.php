<?php

use App\Http\Middleware\AkunAktif;
use App\Http\Middleware\CekPeran;
use App\Http\Middleware\TeksBersih;
use App\Http\Middleware\WajibGantiSandi;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['aktif' => AkunAktif::class, 'peran' => CekPeran::class, 'sandi' => WajibGantiSandi::class]);
        $middleware->prepend(TeksBersih::class);
        // Setelah kata sandi diganti, sesi di perangkat lain otomatis keluar.
        $middleware->authenticateSessions();
        $middleware->redirectGuestsTo('/masuk');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API selalu menjawab dengan JSON, termasuk saat terjadi galat.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
        // Pesannya tampil di layar pembeli, jadi bahasa Laravel yang teknis diganti.
        $exceptions->respond(function (Response $jawaban) {
            $pesan = [
                401 => 'Sesi berakhir. Masuk lagi untuk melanjutkan.',
                404 => 'Data tidak ditemukan. Mungkin sudah dihapus.',
                405 => 'Permintaan tidak dikenali.',
                413 => 'Berkas terlalu besar. Pilih gambar yang lebih kecil.',
                419 => 'Halaman sudah kedaluwarsa. Buka lagi, lalu ulangi.',
                429 => 'Terlalu banyak percobaan. Tunggu satu menit, lalu coba lagi.',
                500 => 'Server sedang bermasalah. Coba lagi sebentar.',
                503 => 'Aplikasi sedang diperbarui. Coba lagi beberapa menit lagi.',
            ][$jawaban->getStatusCode()] ?? null;

            if ($pesan && $jawaban instanceof JsonResponse) {
                $jawaban->setData(['message' => $pesan] + ($jawaban->getStatusCode() === 500 && config('app.debug') ? ['rincian' => $jawaban->getData(true)] : []));
            }

            return $jawaban;
        });
    })->create();
