<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = ['nama', 'nim', 'email', 'password', 'peran', 'nonaktif', 'harus_ganti_sandi'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'harus_ganti_sandi' => 'boolean', 'nonaktif' => 'boolean'];
    }

    public function kios(): HasOne
    {
        return $this->hasOne(Kios::class);
    }

    public function permintaanSandi(): HasOne
    {
        return $this->hasOne(PermintaanSandi::class);
    }

    public function favorit(): BelongsToMany
    {
        return $this->belongsToMany(Menu::class, 'favorit');
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class);
    }

    /** Halaman pertama setelah masuk, sesuai peran. */
    public function beranda(): string
    {
        return match ($this->peran) {
            'penjual' => route('penjual.beranda'),
            'admin' => route('admin.beranda'),
            default => route('kantin'),
        };
    }
}
