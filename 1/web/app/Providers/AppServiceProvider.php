<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Di hosting dengan HTTPS, semua tautan dan gambar ikut memakai https.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Dihitung per akun, karena satu kampus biasanya memakai satu alamat IP Wi-Fi yang sama.
        // Batas per IP tetap ada, tetapi longgar, untuk menahan serangan ke banyak akun sekaligus.
        RateLimiter::for('masuk', fn (Request $request) => [
            Limit::perMinute(10)->by($request->path().'|'.mb_strtolower(isianTeks($request->input('email')))),
            Limit::perMinute(200)->by('ip|'.$request->ip()),
        ]);
    }
}
