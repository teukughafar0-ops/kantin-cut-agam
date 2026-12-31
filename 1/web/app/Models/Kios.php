<?php

namespace App\Models;

use App\Support\Midtrans;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kios extends Model
{
    public const WARNA = [
        'biru' => '#1B2C5E',
        'merah' => '#6F1526',
        'hijau' => '#0C3B2E',
        'jingga' => '#7A350F',
        'toska' => '#0D4654',
        'ungu' => '#43235E',
    ];

    protected $table = 'kios';

    protected $fillable = ['user_id', 'nama', 'kode', 'deskripsi', 'lokasi', 'warna', 'qris', 'buka', 'ikut_jadwal', 'menit_masak', 'aktif'];

    protected function casts(): array
    {
        return ['buka' => 'boolean', 'ikut_jadwal' => 'boolean', 'menit_masak' => 'integer', 'aktif' => 'boolean'];
    }

    /** Aplikasi ini untuk satu kantin, jadi hanya baris pertama yang dipakai. */
    public static function utama(): ?self
    {
        return static::denganRingkasan()->with('jadwal')->where('aktif', true)->orderBy('id')->first();
    }

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function menu(): HasMany
    {
        return $this->hasMany(Menu::class);
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class);
    }

    public function ulasan(): HasMany
    {
        return $this->hasMany(Ulasan::class);
    }

    public function promo(): HasMany
    {
        return $this->hasMany(Promo::class);
    }

    /** Muat nilai bintang, jumlah ulasan, dan panjang antrean sekaligus. */
    public function scopeDenganRingkasan(Builder $q): void
    {
        $q->withAvg(['ulasan as rating' => fn ($q) => $q->tampil()], 'bintang')
            ->withCount(['ulasan as jumlah_ulasan' => fn ($q) => $q->tampil()])
            ->withCount(['pesanan as antrean' => fn ($q) => $q->whereDate('tanggal', today())->whereIn('status', ['menunggu', 'diproses'])]);
    }

    /** Perkiraan menit sampai pesanan baru siap: lama masak ditambah 2 menit tiap antrean. */
    public function estimasi(?int $antrean = null): int
    {
        return $this->menit_masak + 2 * ($antrean ?? $this->antrean ?? 0);
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(KiosJadwal::class)->orderBy('hari');
    }

    /** Kolom "buka" adalah sakelar penjual. Kalau ikut jadwal, jamnya juga harus cocok. */
    public function sedangBuka(): bool
    {
        if (! $this->buka || ! $this->ikut_jadwal) {
            return $this->buka;
        }
        $hariIni = $this->jadwal->firstWhere('hari', now()->dayOfWeekIso);
        $jam = now()->format('H:i:s');

        return $hariIni !== null && $jam >= $hariIni->buka && $jam < $hariIni->tutup;
    }

    /** Contoh: "Buka sampai 16.00", "Buka besok pukul 07.00", "Tutup sementara". */
    public function keteranganBuka(): string
    {
        $jam = fn (string $j) => str_replace(':', '.', substr($j, 0, 5));

        if (! $this->buka) {
            return 'Tutup sementara';
        }
        if (! $this->ikut_jadwal) {
            return 'Buka';
        }
        if ($this->sedangBuka()) {
            return 'Buka sampai '.$jam($this->jadwal->firstWhere('hari', now()->dayOfWeekIso)->tutup);
        }

        for ($i = 0; $i <= 7; $i++) {
            $hari = now()->addDays($i);
            $j = $this->jadwal->firstWhere('hari', $hari->dayOfWeekIso);
            if ($j && ($i > 0 || now()->format('H:i:s') < $j->buka)) {
                $kapan = [0 => 'hari ini', 1 => 'besok'][$i] ?? 'hari '.KiosJadwal::HARI[$j->hari];

                return 'Buka '.$kapan.' pukul '.$jam($j->buka);
            }
        }

        return 'Tutup';
    }

    public function hex(): string
    {
        return self::WARNA[$this->warna] ?? self::WARNA['biru'];
    }

    public function terimaQris(): bool
    {
        return Midtrans::aktif() || $this->qris !== null;
    }

    public function bisaDipesan(): bool
    {
        return $this->aktif && $this->sedangBuka();
    }
}
