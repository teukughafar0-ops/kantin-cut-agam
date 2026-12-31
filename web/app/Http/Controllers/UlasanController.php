<?php

namespace App\Http\Controllers;

use App\Models\Kios;
use App\Models\Ulasan;
use Illuminate\Http\Request;

class UlasanController extends Controller
{
    public function penjual(Request $request)
    {
        $kios = Kios::denganRingkasan()->findOrFail($request->user()->kios->id);

        return view('penjual.ulasan', ['kios' => $kios, 'ulasan' => $kios->ulasan()->with(['pembeli', 'pesanan.item', 'pesanan.kios'])->latest()->latest('id')->paginate(15)]);
    }

    public function balas(Request $request, Ulasan $ulasan)
    {
        abort_unless($ulasan->kios_id === $request->user()->kios->id, 404);
        $ulasan->update($request->validate(['balasan' => ['required', 'string', 'max:300']]));

        return back()->with('info', 'Balasan dikirim.');
    }

    public function admin(Request $request)
    {
        return view('admin.ulasan', ['ulasan' => Ulasan::with(['pembeli', 'kios'])
            ->when($request->query('rendah'), fn ($q) => $q->where('bintang', '<=', 2))
            ->latest()->latest('id')->paginate(20)->withQueryString(), 'rendah' => (bool) $request->query('rendah')]);
    }

    /** Admin menyembunyikan ulasan yang kasar. Nilainya ikut tidak dihitung. */
    public function sembunyikan(Request $request, Ulasan $ulasan)
    {
        $ulasan->update(['disembunyikan' => $this->tujuan($request, $ulasan->disembunyikan)]);

        return back()->with('info', $ulasan->disembunyikan ? 'Ulasan disembunyikan.' : 'Ulasan ditampilkan lagi.');
    }
}
