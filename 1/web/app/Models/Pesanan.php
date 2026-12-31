<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Pesanan extends Model
{
    public const STATUS = [
        'menunggu' => 'Menunggu',
        'diproses' => 'Disiapkan',
        'siap' => 'Siap diambil',
        'selesai' => 'Selesai',
        'batal' => 'Dibatalkan',
    ];

    protected $table = 'pesanan';

    protected $fillable = [
        'user_id', 'kios_id', 'tanggal', 'nomor', 'status', 'metode',
        'status_bayar', 'bukti_bayar', 'sidik_bukti', 'total', 'catatan', 'alasan_batal',
        'otomatis', 'midtrans_id', 'midtrans_qr', 'siap_pada', 'tidak_diambil', 'diproses_pada', 'selesai_pada', 'dibatalkan_pada',
        'promo_id', 'promo_kode', 'subtotal', 'diskon',
        'pengembalian', 'cara_pengembalian', 'catatan_pengembalian', 'dikembalikan_pada',
    ];

    protected $attributes = ['status' => 'menunggu', 'status_bayar' => 'belum', 'otomatis' => false, 'tidak_diambil' => false];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d', 'total' => 'integer', 'nomor' => 'integer',
            'otomatis' => 'boolean', 'tidak_diambil' => 'boolean', 'siap_pada' => 'datetime', 'dikembalikan_pada' => 'datetime',
            'diproses_pada' => 'datetime', 'selesai_pada' => 'datetime', 'dibatalkan_pada' => 'datetime', 'subtotal' => 'integer', 'diskon' => 'integer',
        ];
    }

    public function pembeli(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kios(): BelongsTo
    {
        return $this->belongsTo(Kios::class);
    }

    public function item(): HasMany
    {
        return $this->hasMany(PesananItem::class);
    }

    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class);
    }

    public function bisaDiulas(): bool
    {
        return $this->status === 'selesai' && $this->ulasan === null;
    }

    /** Perkiraan jam siap, atau null kalau pesanan sudah siap, batal, atau belum dibayar. */
    public function perkiraanSiap(): ?Carbon
    {
        if ($this->status === 'diproses') {
            $jam = ($this->diproses_pada ?? $this->created_at)->copy()->addMinutes($this->kios->menit_masak);
        } elseif ($this->status === 'menunggu' && ($this->metode === 'tunai' || $this->status_bayar !== 'belum')) {
            $jam = now()->addMinutes($this->kios->estimasi($this->antreanDiDepan()));
        } else {
            return null;
        }

        return $jam->max(now()->addMinute());
    }

    /** Riwayat waktu tiap tahap untuk ditampilkan ke pembeli. */
    public function linimasa(): array
    {
        $tahap = [['Pesanan dikirim', $this->created_at], ['Mulai disiapkan', $this->diproses_pada], ['Siap diambil', $this->siap_pada], ['Selesai diambil', $this->selesai_pada]];
        if ($this->status === 'batal') {
            $tahap = array_filter($tahap, fn ($t) => $t[1] !== null);
            $tahap[] = ['Dibatalkan', $this->dibatalkan_pada ?? $this->updated_at];
        }

        return array_values(array_map(fn ($t) => ['nama' => $t[0], 'jam' => $t[1]?->format('H.i')], $tahap));
    }

    public function antrean(): string
    {
        return $this->kios->kode.'-'.str_pad((string) $this->nomor, 3, '0', STR_PAD_LEFT);
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status];
    }

    public function labelBayar(): string
    {
        $metode = $this->metode === 'qris' ? 'QRIS' : 'Tunai';

        return $metode.', '.match ($this->status_bayar) {
            'lunas' => 'lunas',
            'diperiksa' => 'bukti sedang diperiksa',
            default => 'belum dibayar',
        };
    }

    public function masihJalan(): bool
    {
        return in_array($this->status, ['menunggu', 'diproses', 'siap'], true);
    }

    public function labelPengembalian(): ?string
    {
        if ($this->pengembalian === 'perlu') {
            return $this->status_bayar === 'lunas'
                ? 'Uang '.rupiah($this->total).' akan dikembalikan penjual.'
                : 'Pembayaranmu sedang diperiksa penjual untuk pengembalian uang.';
        }
        if ($this->pengembalian !== 'selesai') {
            return null;
        }
        if ($this->cara_pengembalian === 'tidak_masuk') {
            return 'Penjual memeriksa dan pembayarannya tidak masuk, jadi tidak ada uang yang dikembalikan.';
        }

        return 'Uang '.rupiah($this->total).' sudah dikembalikan '.($this->cara_pengembalian === 'tunai' ? 'tunai' : 'lewat transfer')
            .' pada '.$this->dikembalikan_pada->translatedFormat('j F Y, H.i').'.';
    }

    /** Pembeli hanya boleh membatalkan sebelum disiapkan dan sebelum mengirim bukti bayar. */
    public function bisaDibatalkanPembeli(): bool
    {
        return $this->status === 'menunggu' && $this->status_bayar === 'belum';
    }

    /** Pesanan QRIS baru boleh dimasak setelah pembayarannya diterima. */
    public function bisaDimasak(): bool
    {
        return $this->status === 'menunggu' && ($this->metode === 'tunai' || $this->status_bayar === 'lunas');
    }

    /** Gambar QRIS yang harus dipindai: dari Midtrans, atau gambar milik kios. */
    public function gambarQris(): ?string
    {
        if ($this->otomatis) {
            return $this->midtrans_qr;
        }

        return $this->kios->qris ? asset($this->kios->qris) : null;
    }

    /** Penjual boleh menandai tidak diambil setelah pesanan tunai cukup lama siap. */
    public function bisaDitandaiTidakDiambil(): bool
    {
        return $this->status === 'siap' && $this->status_bayar !== 'lunas'
            && $this->siap_pada?->lte(now()->subMinutes(config('kantin.tunggu_ambil_menit')));
    }

    /** Pesanan baru yang bisa langsung ditangani penjual. QRIS yang belum dibayar belum dihitung. */
    public function scopePerluDitangani(Builder $q): void
    {
        $q->where('status', 'menunggu')->where(fn ($q) => $q->where('metode', 'tunai')->orWhere('status_bayar', '!=', 'belum'));
    }

    /** Banyaknya pesanan di kios yang sama yang harus dimasak lebih dulu. */
    public function antreanDiDepan(): int
    {
        if (! in_array($this->status, ['menunggu', 'diproses'], true)) {
            return 0;
        }

        return static::where('kios_id', $this->kios_id)
            ->whereDate('tanggal', $this->tanggal)
            ->whereIn('status', ['menunggu', 'diproses'])
            ->where('nomor', '<', $this->nomor)
            ->count();
    }
}
