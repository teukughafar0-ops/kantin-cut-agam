<?php

namespace App\Support;

use App\Models\Kios;
use App\Models\Pesanan;
use Illuminate\Database\Eloquent\Builder;

/** Angka ringkas hari ini untuk halaman depan penjual dan admin. */
class Dasbor
{
    public static function ringkas(?Kios $kios): array
    {
        $dasar = fn (): Builder => Pesanan::query()->when($kios, fn ($q) => $q->where('kios_id', $kios->id));
        $omzet = fn ($tanggal) => (int) $dasar()->where('status', 'selesai')->whereDate('tanggal', $tanggal)->sum('total');
        // Dibandingkan dengan hari yang sama minggu lalu, karena kantin ramai menurut hari kuliah.
        $lalu = $omzet(today()->subWeek());
        $kini = $omzet(today());

        return [
            'omzet' => $kini,
            'omzet_lalu' => $lalu,
            'selesai' => $dasar()->where('status', 'selesai')->whereDate('tanggal', today())->count(),
            'batal' => $dasar()->where('status', 'batal')->whereDate('tanggal', today())->count(),
            'menunggu' => $dasar()->where('status', 'menunggu')->count(),
            'diproses' => $dasar()->where('status', 'diproses')->count(),
            'siap' => $dasar()->where('status', 'siap')->count(),
            'perlu_dikembalikan' => $dasar()->where('pengembalian', 'perlu')->count(),
        ];
    }
}
