<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $kios = $request->user()->kios;

        $menu = $kios->menu()->with('grup.pilihan')->orderBy('nama')->get();

        return view('penjual.menu', [
            'menu' => $menu->groupBy('kategori'),
            'jumlahMenu' => $menu->count(),
            'fotoAsli' => $menu->filter(fn ($m) => $m->fotoAsli())->count(),
        ]);
    }

    public function form(Request $request, ?Menu $menu = null)
    {
        if ($menu?->exists) {
            $this->pastikanMilik($request, $menu);
        }

        return view('penjual.menu-form', ['menu' => $menu ?? new Menu(['kategori' => 'makanan'])]);
    }

    public function simpan(Request $request, ?Menu $menu = null)
    {
        if ($menu?->exists) {
            $this->pastikanMilik($request, $menu);
        }

        $request->merge(['harga' => angkaRupiah($request->input('harga'))]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:80'],
            'kategori' => ['required', Rule::in(array_keys(Menu::KATEGORI))],
            'harga' => ['required', 'integer', 'min:500', 'max:1000000'],
            'deskripsi' => ['nullable', 'string', 'max:150'],
            'stok' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'foto' => ['nullable', ...Menu::ATURAN_FOTO],
        ]);

        unset($data['foto']);
        if ($request->hasFile('foto')) {
            $data['foto'] = simpanGambar($request->file('foto'), 'menu', $menu?->foto);
        }

        if ($menu?->exists) {
            $menu->update($data);
        } else {
            $request->user()->kios->menu()->create($data);
        }

        return redirect()->route('penjual.menu')->with('info', $data['nama'].' disimpan.');
    }

    public function foto(Request $request, Menu $menu)
    {
        $this->pastikanMilik($request, $menu);
        $request->validate(['foto' => ['required', ...Menu::ATURAN_FOTO]]);
        $menu->update(['foto' => simpanGambar($request->file('foto'), 'menu', $menu->foto)]);

        return $request->expectsJson()
            ? response()->json(['foto' => asset($menu->foto)])
            : back()->with('info', 'Foto '.$menu->nama.' diganti.');
    }

    public function stok(Request $request, Menu $menu)
    {
        $this->pastikanMilik($request, $menu);
        $menu->update($request->validate(['stok' => ['nullable', 'integer', 'min:0', 'max:9999']]) + ['stok' => null]);

        return back()->with('info', $menu->stok === null ? 'Stok '.$menu->nama.' tanpa batas.' : 'Stok '.$menu->nama.' menjadi '.$menu->stok.'.');
    }

    public function tersedia(Request $request, Menu $menu)
    {
        $this->pastikanMilik($request, $menu);
        $menu->update(['tersedia' => $this->tujuan($request, $menu->tersedia)]);

        return back()->with('info', $menu->nama.($menu->tersedia ? ' tersedia lagi.' : ' ditandai habis.'));
    }

    public function hapus(Request $request, Menu $menu)
    {
        $this->pastikanMilik($request, $menu);
        hapusGambar($menu->foto);
        $menu->delete();

        return redirect()->route('penjual.menu')->with('info', $menu->nama.' dihapus.');
    }

    private function pastikanMilik(Request $request, Menu $menu): void
    {
        abort_unless($menu->kios_id === $request->user()->kios->id, 404);
    }
}
