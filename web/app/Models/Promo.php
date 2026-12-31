<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promo extends Model
{
    protected $table = 'promo';

    protected $fillable = ['kios_id', 'kode', 'jenis', 'nilai', 'maks_diskon', 'minimal', 'mulai', 'sampai', 'kuota', 'sekali', 'aktif'];

    protected function casts(): array
    {
        return ['nilai' => 'integer', 'maks_diskon' => 'integer', 'minimal' => 'integer', 'kuota' => 'integer',
            'mulai' => 'date', 'sampai' => 'date', 'sekali' => 'boolean', 'aktif' => 'boolean'];
    }

    public function kios(): BelongsTo
    {
        return $this->belongsTo(Kios::class);
    }

    public function scopeBerlaku(Builder $q): void
    {
        $q->where('aktif', true)->whereDate('mulai', '<=', today())->whereDate('sampai', '>=', today());
    }

    public function terpakai(): int
    {
        return Pesanan::where('promo_id', $this->id)->where('status', '!=', 'batal')->count();
    }

    public function judul(): string
    {
        return 'Diskon '.($this->jenis === 'persen'
            ? $this->nilai.'%'.($this->maks_diskon ? ' sampai '.rupiah($this->maks_diskon) : '')
            : rupiah($this->nilai));
    }

    public function syarat(): string
    {
        return 'Minimal belanja '.rupiah($this->minimal).', sampai '.$this->sampai->translatedFormat('j F').($this->sekali ? ', sekali pakai' : '');
    }

    public function hitung(int $subtotal): int
    {
        if ($subtotal < $this->minimal) {
            return 0;
        }
        $diskon = $this->jenis === 'persen' ? intdiv($subtotal * $this->nilai, 100) : $this->nilai;

        return min($diskon, $this->maks_diskon ?? $diskon, $subtotal);
    }

    /** Alasan promo tidak bisa dipakai, atau null kalau bisa. */
    public function masalah(User $user, int $subtotal): ?string
    {
        if (! $this->aktif || today()->lt($this->mulai) || today()->gt($this->sampai)) {
            return 'Promo '.$this->kode.' sudah tidak berlaku.';
        }
        if ($subtotal < $this->minimal) {
            return 'Belanja '.rupiah($this->minimal - $subtotal).' lagi untuk memakai '.$this->kode.'.';
        }
        if ($this->kuota !== null && $this->terpakai() >= $this->kuota) {
            return 'Kuota promo '.$this->kode.' sudah habis.';
        }
        if ($this->sekali && Pesanan::where('promo_id', $this->id)->where('user_id', $user->id)->where('status', '!=', 'batal')->exists()) {
            return 'Promo '.$this->kode.' sudah pernah kamu pakai.';
        }

        return null;
    }
}
