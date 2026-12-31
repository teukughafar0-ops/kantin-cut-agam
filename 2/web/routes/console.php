<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

// Untuk admin yang lupa kata sandi: php artisan kantin:sandi admin@kantin.test
Artisan::command('kantin:sandi {email}', function (string $email) {
    $user = User::firstWhere('email', $email);
    if (! $user) {
        $this->error('Email tidak ditemukan.');

        return 1;
    }

    $sandi = $this->secret('Kata sandi baru (minimal 8 karakter)');
    if (strlen((string) $sandi) < 8) {
        $this->error('Kata sandi minimal 8 karakter.');

        return 1;
    }

    $user->update(['password' => $sandi, 'harus_ganti_sandi' => false]);
    $user->tokens()->delete();
    $this->info('Kata sandi '.$user->nama.' diganti.');

    return 0;
})->purpose('Ganti kata sandi sebuah akun lewat terminal');
