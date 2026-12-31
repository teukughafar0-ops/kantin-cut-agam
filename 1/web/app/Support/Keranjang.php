<?php

namespace App\Support;

use App\Models\Menu;
use Illuminate\Support\Collection;

/**
 * Keranjang disimpan di session dalam bentuk [kunci => jumlah].
 * Kunci berisi nomor menu dan pilihannya: "12" atau "12:3-7". Menu yang sama dengan
 * pilihan berbeda menjadi baris berbeda. Aplikasi Flutter memakai bentuk kunci yang sama.
 */
class Keranjang
{
    public const MAKS = 20;

    public const POLA_KUNCI = '/^\d{1,9}(:\d{1,9}(-\d{1,9}){0,19})?$/';

    public static function isi(): array
    {
        return session('keranjang', []);
    }

    /** @param array<int|string> $pilihan */
    public static function kunci(int $menuId, array $pilihan = []): string
    {
        $pilihan = array_unique(array_map('intval', $pilihan));
        sort($pilihan);

        return $menuId.($pilihan === [] ? '' : ':'.implode('-', $pilihan));
    }

    public static function menuId(string $kunci): int
    {
        return (int) strtok($kunci, ':');
    }

    /** @return array<int> */
    public static function pilihanId(string $kunci): array
    {
        $ekor = explode(':', $kunci)[1] ?? '';

        return $ekor === '' ? [] : array_map('intval', explode('-', $ekor));
    }

    public static function atur(string $kunci, int $jumlah): void
    {
        $isi = self::isi();

        if ($jumlah > 0) {
            $isi[$kunci] = min($jumlah, self::MAKS);
        } else {
            unset($isi[$kunci]);
        }

        session(['keranjang' => $isi]);
    }

    /** Kosongkan semua baris milik satu kios. */
    public static function hapusKios(int $kiosId): void
    {
        $menu = Menu::where('kios_id', $kiosId)->pluck('id')->all();
        session(['keranjang' => array_filter(
            self::isi(), fn ($kunci) => ! in_array(self::menuId((string) $kunci), $menu, true), ARRAY_FILTER_USE_KEY
        )]);
    }

    public static function jumlahItem(): int
    {
        return array_sum(self::isi());
    }

    /** Banyaknya tiap menu di keranjang, semua pilihannya digabung. */
    public static function perMenu(): array
    {
        $hasil = [];
        foreach (self::isi() as $kunci => $jumlah) {
            $id = self::menuId((string) $kunci);
            $hasil[$id] = ($hasil[$id] ?? 0) + $jumlah;
        }

        return $hasil;
    }

    /**
     * Gabungkan isi keranjang dengan data menu, hitung harga satuan, dan cari masalahnya.
     *
     * @param  array<string, int>  $isi
     * @param  Collection<int, Menu>  $menu
     */
    public static function uraikan(array $isi, Collection $menu): Collection
    {
        $menu = $menu->keyBy('id');
        $terpakai = [];

        return collect($isi)->map(function ($jumlah, $kunci) use ($menu, &$terpakai) {
            $kunci = (string) $kunci;
            $m = $menu->get(self::menuId($kunci));
            if (! $m) {
                return null;
            }

            $ids = self::pilihanId($kunci);
            $pilihan = $m->grup->flatMap->pilihan->whereIn('id', $ids)->values();
            $terpakai[$m->id] = ($terpakai[$m->id] ?? 0) + $jumlah;

            return (object) [
                'kunci' => $kunci,
                'menu' => $m,
                'pilihan' => $pilihan,
                'opsi' => $pilihan->pluck('nama')->implode(', '),
                'jumlah' => $jumlah,
                'harga' => $m->harga + $pilihan->sum('harga'),
                'masalah' => self::masalah($m, $pilihan, count($ids), $terpakai[$m->id]),
            ];
        })->filter()->values();
    }

    private static function masalah(Menu $m, Collection $pilihan, int $diminta, int $jumlah): ?string
    {
        if (! $m->bisaDipesan()) {
            return $m->nama.' sedang habis.';
        }
        if ($m->stok !== null && $jumlah > $m->stok) {
            return $m->nama.' tinggal '.$m->stok.'.';
        }
        if ($pilihan->count() !== $diminta) {
            return 'Pilihan '.$m->nama.' sudah berubah. Pilih ulang.';
        }
        if ($habis = $pilihan->firstWhere('tersedia', false)) {
            return $habis->nama.' untuk '.$m->nama.' sedang habis.';
        }
        foreach ($m->grup as $grup) {
            $dipilih = $pilihan->where('grup_id', $grup->id)->count();
            if ($grup->jenis === 'satu' && $grup->pilihan->isNotEmpty() && $dipilih !== 1) {
                return 'Pilih satu '.mb_strtolower($grup->nama).' untuk '.$m->nama.'.';
            }
        }

        return null;
    }

    /** Isi keranjang dikelompokkan per kios, karena tiap kios punya antrean sendiri. */
    public static function perKios(): Collection
    {
        $isi = self::isi();

        if ($isi === []) {
            return collect();
        }

        $menu = Menu::with(['kios.jadwal', 'grup.pilihan'])
            ->whereIn('id', array_map(fn ($k) => self::menuId((string) $k), array_keys($isi)))->get();

        // Menu yang sudah dihapus penjual ikut dibuang, supaya angka di ikon keranjang tetap benar.
        $ada = $menu->pluck('id')->all();
        $sisa = array_filter($isi, fn ($k) => in_array(self::menuId((string) $k), $ada, true), ARRAY_FILTER_USE_KEY);
        if (count($sisa) !== count($isi)) {
            session(['keranjang' => $sisa]);
        }

        return self::uraikan($sisa, $menu)->sortBy(fn ($b) => $b->menu->nama)
            ->groupBy(fn ($b) => $b->menu->kios_id)
            ->map(fn (Collection $baris) => (object) [
                'kios' => $baris->first()->menu->kios,
                'baris' => $baris,
                'total' => $baris->sum(fn ($b) => $b->harga * $b->jumlah),
                'jumlah' => $baris->sum('jumlah'),
                'masalah' => $baris->pluck('masalah')->filter()->first(),
            ]);
    }
}
