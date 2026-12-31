<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    public const KATEGORI = ['makanan' => 'Makanan', 'minuman' => 'Minuman', 'camilan' => 'Camilan'];

    public const ATURAN_FOTO = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

    public const WARNA = ['makanan' => '#0C3B2E', 'minuman' => '#0D4654', 'camilan' => '#7A350F'];

    protected $table = 'menu';

    protected $fillable = ['kios_id', 'nama', 'kategori', 'harga', 'deskripsi', 'foto', 'tersedia', 'stok'];

    protected function casts(): array
    {
        return ['tersedia' => 'boolean', 'harga' => 'integer', 'stok' => 'integer'];
    }

    /** Foto yang diunggah penjual, bukan gambar contoh bawaan. */
    public function fotoAsli(): bool
    {
        return str_starts_with((string) $this->foto, 'uploads/');
    }

    /** Warna latar gambar menurut kategori. */
    public function hex(): string
    {
        return self::WARNA[$this->kategori];
    }

    public function grup(): HasMany
    {
        return $this->hasMany(MenuGrup::class)->orderBy('id');
    }

    /** Tersedia menurut penjual dan stoknya belum habis. */
    public function bisaDipesan(): bool
    {
        return $this->tersedia && $this->stok !== 0;
    }

    public function punyaPilihan(): bool
    {
        return $this->grup->contains(fn (MenuGrup $g) => $g->pilihan->isNotEmpty());
    }

    public function kios(): BelongsTo
    {
        return $this->belongsTo(Kios::class);
    }
}
