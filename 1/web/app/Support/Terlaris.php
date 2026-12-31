<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Terlaris
{
    /** Jumlah terjual tiap menu dalam 30 hari terakhir: [menu_id => jumlah], terbanyak di depan. */
    public static function peta(): array
    {
        return Cache::remember('terlaris', 60, fn () => DB::table('pesanan_item')
            ->join('pesanan', 'pesanan.id', '=', 'pesanan_item.pesanan_id')
            ->where('pesanan.status', 'selesai')->where('pesanan.tanggal', '>=', today()->subDays(30)->toDateString())
            ->whereNotNull('menu_id')->selectRaw('menu_id, SUM(jumlah) as terjual')
            ->groupBy('menu_id')->orderByDesc('terjual')->orderBy('menu_id')->pluck('terjual', 'menu_id')
            ->map(fn ($n) => (int) $n)->all());
    }
}
