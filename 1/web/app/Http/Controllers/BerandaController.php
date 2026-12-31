<?php

namespace App\Http\Controllers;

use App\Models\Kios;
use App\Models\PermintaanSandi;
use App\Models\Ulasan;
use App\Support\Dasbor;
use App\Support\Terlaris;
use Illuminate\Http\Request;

class BerandaController extends Controller
{
    public function penjual(Request $request)
    {
        $kios = Kios::denganRingkasan()->findOrFail($request->user()->kios->id);
        $terjual = Terlaris::peta();
        $menu = $kios->menu()->get();

        return view('penjual.beranda', Dasbor::ringkas($kios) + [
            'kios' => $kios,
            'laris' => $menu->filter(fn ($m) => isset($terjual[$m->id]))->sortByDesc(fn ($m) => $terjual[$m->id])->take(4),
            'terjual' => $terjual,
            'menipis' => $menu->filter(fn ($m) => $m->stok !== null && $m->stok <= 5)->sortBy('stok'),
            'ulasan' => $kios->ulasan()->tampil()->with('pembeli')->latest()->latest('id')->limit(3)->get(),
            'belumDibalas' => $kios->ulasan()->tampil()->whereNull('balasan')->count(),
            'promoAktif' => $kios->promo()->berlaku()->count(),
        ]);
    }

    public function admin()
    {
        return view('admin.beranda', Dasbor::ringkas(null) + [
            'kios' => Kios::utama(),
            'ulasan' => Ulasan::with('pembeli')->latest()->latest('id')->limit(4)->get(),
            'permintaan' => PermintaanSandi::count(),
        ]);
    }
}
