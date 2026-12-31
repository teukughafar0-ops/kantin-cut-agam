<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kios;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Promo;
use App\Models\Ulasan;
use App\Support\Dasbor;
use App\Support\LayananPesanan;
use App\Support\Midtrans;
use App\Support\Sajian;
use App\Support\Terlaris;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PenjualController extends Controller
{
    public function beranda(Request $request)
    {
        $kios = Kios::denganRingkasan()->findOrFail($request->user()->kios->id);
        $terjual = Terlaris::peta();
        $menu = $kios->menu()->get();

        return response()->json(Dasbor::ringkas($kios) + [
            'kios' => Sajian::kios($kios),
            'belum_dibalas' => $kios->ulasan()->tampil()->whereNull('balasan')->count(),
            'laris' => $menu->filter(fn ($m) => isset($terjual[$m->id]))->sortByDesc(fn ($m) => $terjual[$m->id])->take(4)
                ->map(fn ($m) => ['nama' => $m->nama, 'jumlah' => $terjual[$m->id]])->values(),
            'menipis' => $menu->filter(fn ($m) => $m->stok !== null && $m->stok <= 5)->sortBy('stok')
                ->map(fn ($m) => ['nama' => $m->nama, 'jumlah' => $m->stok])->values(),
        ]);
    }

    public function ulasan(Request $request)
    {
        return response()->json(['ulasan' => $request->user()->kios->ulasan()->tampil()->with('pembeli')->latest()->latest('id')->limit(50)->get()
            ->map(fn ($u) => Sajian::ulasan($u))]);
    }

    public function balas(Request $request, Ulasan $ulasan)
    {
        abort_unless($ulasan->kios_id === $request->user()->kios->id, 404);
        $ulasan->update($request->validate(['balasan' => ['required', 'string', 'max:300']]));

        return response()->json(['ulasan' => Sajian::ulasan($ulasan)]);
    }

    public function promo(Request $request)
    {
        return response()->json(['promo' => $request->user()->kios->promo()->orderByDesc('aktif')->orderByDesc('sampai')->get()
            ->map(fn ($p) => Sajian::promo($p) + ['terpakai' => $p->terpakai(), 'kuota' => $p->kuota])]);
    }

    public function aturPromo(Request $request, Promo $promo)
    {
        abort_unless($promo->kios_id === $request->user()->kios->id, 404);
        $promo->update($request->validate(['aktif' => ['required', 'boolean']]));

        return response()->json(['promo' => Sajian::promo($promo)]);
    }

    public function antrean(Request $request)
    {
        $kios = $request->user()->kios;
        $kios->pesanan()->where('otomatis', true)->where('status', 'menunggu')->where('status_bayar', 'belum')
            ->limit(10)->get()->each(fn ($p) => Midtrans::segarkan($p));
        $pesanan = $kios->pesanan()->with(['pembeli', 'item', 'kios'])
            ->whereIn('status', ['menunggu', 'diproses', 'siap'])->orderBy('tanggal')->orderBy('nomor')->get();

        return response()->json([
            'kios' => Sajian::kios($kios),
            'perlu_dikembalikan' => $kios->pesanan()->where('pengembalian', 'perlu')->count(),
            'pesanan' => $pesanan->map(fn ($p) => Sajian::pesanan($p) + ['pembeli' => $p->pembeli->nama]),
        ]);
    }

    public function aksi(Request $request, Pesanan $pesanan)
    {
        abort_unless($pesanan->kios_id === $request->user()->kios->id, 404);
        $data = $request->validate(['aksi' => ['required', Rule::in(LayananPesanan::AKSI)]]);
        LayananPesanan::aksiPenjual($pesanan, $data['aksi']);

        return response()->json(['pesanan' => Sajian::pesanan($pesanan->fresh())]);
    }

    public function menu(Request $request)
    {
        $menu = $request->user()->kios->menu()->with('grup.pilihan')->orderBy('kategori')->orderBy('nama')->get();

        return response()->json(['menu' => $menu->map(fn ($m) => Sajian::menu($m))]);
    }

    public function tersedia(Request $request, Menu $menu)
    {
        abort_unless($menu->kios_id === $request->user()->kios->id, 404);
        $data = $request->validate(['tersedia' => ['required', 'boolean']]);
        $menu->update($data);

        return response()->json(['menu' => Sajian::menu($menu)]);
    }

    public function fotoMenu(Request $request, Menu $menu)
    {
        abort_unless($menu->kios_id === $request->user()->kios->id, 404);
        $request->validate(['foto' => ['required', ...Menu::ATURAN_FOTO]]);
        $menu->update(['foto' => simpanGambar($request->file('foto'), 'menu', $menu->foto)]);

        return response()->json(['menu' => Sajian::menu($menu)]);
    }

    public function stok(Request $request, Menu $menu)
    {
        abort_unless($menu->kios_id === $request->user()->kios->id, 404);
        $menu->update($request->validate(['stok' => ['present', 'nullable', 'integer', 'min:0', 'max:9999']]));

        return response()->json(['menu' => Sajian::menu($menu)]);
    }

    public function pengembalian(Request $request)
    {
        $pesanan = $request->user()->kios->pesanan()->with(['pembeli', 'item', 'kios'])->whereNotNull('pengembalian')
            ->orderBy('pengembalian')->latest('id')->limit(50)->get();

        return response()->json(['pesanan' => $pesanan->map(fn ($p) => Sajian::pesanan($p) + ['pembeli' => $p->pembeli->nama])]);
    }

    public function kembalikan(Request $request, Pesanan $pesanan)
    {
        abort_unless($pesanan->kios_id === $request->user()->kios->id, 404);
        $data = $request->validate([
            'cara' => ['required', Rule::in(['tunai', 'transfer', 'tidak_masuk'])],
            'catatan' => ['nullable', 'string', 'max:150'],
        ]);
        LayananPesanan::kembalikanUang($pesanan, $data['cara'], $data['catatan'] ?? null);

        return response()->json(['pesanan' => Sajian::pesanan($pesanan->fresh())]);
    }

    public function buka(Request $request)
    {
        $data = $request->validate(['buka' => ['required', 'boolean']]);
        $kios = $request->user()->kios;
        $kios->update($data);

        return response()->json(['kios' => Sajian::kios($kios)]);
    }
}
