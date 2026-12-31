<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ulasan extends Model
{
    protected $table = 'ulasan';

    protected $fillable = ['pesanan_id', 'user_id', 'kios_id', 'bintang', 'komentar', 'balasan', 'disembunyikan'];

    protected function casts(): array
    {
        return ['bintang' => 'integer', 'disembunyikan' => 'boolean'];
    }

    public function scopeTampil(Builder $q): void
    {
        $q->where('disembunyikan', false);
    }

    public function pembeli(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kios(): BelongsTo
    {
        return $this->belongsTo(Kios::class);
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class);
    }

    /** Nama belakang disingkat untuk menjaga privasi, contoh: Budi S. */
    public function namaSingkat(): string
    {
        $kata = preg_split('/\s+/', trim($this->pembeli->nama));

        return $kata[0].(count($kata) > 1 ? ' '.mb_substr(end($kata), 0, 1).'.' : '');
    }
}
