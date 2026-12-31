<?php

namespace App\Http\Controllers;

use App\Models\Kios;
use App\Models\Menu;
use App\Support\Keranjang;
use App\Support\Terlaris;
use Illuminate\Http\Request;

class KantinController extends Controller
{
    /** Halaman utama mahasiswa: seluruh menu kantin dalam satu daftar. */
    public function index(Request $request)
    {
        $user = $request->user();
        $kios = Kios::utama();
        $terjual = Terlaris::peta();

        $menu = $kios ? $kios->menu()->with('grup.pilihan')->orderBy('nama')->get()->each(fn ($m) => $m->setRelation('kios', $kios))
            ->sortBy(fn ($m) => [! $m->bisaDipesan(), -($terjual[$m->id] ?? 0)]) : collect();
        $laris = $menu->filter(fn ($m) => $m->bisaDipesan() && isset($terjual[$m->id]))->sortByDesc(fn ($m) => $terjual[$m->id])->take(3);

        return view('mahasiswa.kantin', [
            'kios' => $kios,
            'cari' => isianTeks($request->query('cari')),
            'menu' => $menu->groupBy('kategori'),
            'andalan' => $laris->pluck('id')->all(),
            'promo' => $kios ? $kios->promo()->berlaku()->orderBy('sampai')->get() : collect(),
            'berjalan' => $user->pesanan()->with(['kios', 'item'])->whereIn('status', ['menunggu', 'diproses', 'siap'])
                ->whereDate('tanggal', today())->latest('id')->get(),
            'isi' => Keranjang::perMenu(),
            'favorit' => $user->favorit()->pluck('menu.id')->all(),
            'kelompok' => $kios ? Keranjang::perKios()->get($kios->id) : null,
        ]);
    }

    public function ulasan(Kios $kios)
    {
        abort_unless($kios->aktif, 404);
        $sebaran = $kios->ulasan()->tampil()->selectRaw('bintang, COUNT(*) as n')->groupBy('bintang')->pluck('n', 'bintang');

        return view('mahasiswa.ulasan', [
            'kios' => Kios::denganRingkasan()->findOrFail($kios->id),
            'sebaran' => $sebaran,
            'ulasan' => $kios->ulasan()->tampil()->with(['pembeli', 'pesanan.item'])->latest()->latest('id')->paginate(15),
        ]);
    }

    /** Halaman memilih level pedas, tambahan, dan sebagainya. */
    public function pilih(Menu $menu)
    {
        abort_unless($menu->kios->aktif, 404);
        $menu->load(['kios.jadwal', 'grup.pilihan']);

        return view('mahasiswa.pilih', compact('menu'));
    }

    public function favorit(Request $request)
    {
        $menu = $request->user()->favorit()->with(['kios.jadwal', 'grup.pilihan'])
            ->whereHas('kios', fn ($q) => $q->where('aktif', true))->orderBy('nama')->get();

        return view('mahasiswa.favorit', ['menu' => $menu, 'isi' => Keranjang::perMenu(), 'favorit' => $menu->pluck('id')->all(), 'terjual' => Terlaris::peta()]);
    }

    public function ubahFavorit(Request $request, Menu $menu)
    {
        $hasil = $request->user()->favorit()->toggle($menu->id);
        $ada = $hasil['attached'] !== [];

        return $request->expectsJson() ? response()->json(['favorit' => $ada])
            : back()->with('info', $menu->nama.($ada ? ' masuk favorit.' : ' dihapus dari favorit.'));
    }
}
