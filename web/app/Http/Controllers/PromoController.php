<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromoController extends Controller
{
    public function index(Request $request)
    {
        return view('penjual.promo', ['promo' => $request->user()->kios->promo()->orderByDesc('aktif')->orderByDesc('sampai')->get()]);
    }

    public function simpan(Request $request)
    {
        $kios = $request->user()->kios;
        $request->merge(['kode' => strtoupper(isianTeks($request->input('kode')))]
            + array_map('angkaRupiah', $request->only(['nilai', 'minimal', 'maks_diskon'])));
        $persen = $request->input('jenis') === 'persen';
        $data = $request->validate([
            'kode' => ['required', 'alpha_num:ascii', 'max:15', Rule::unique('promo', 'kode')->where('kios_id', $kios->id)],
            'jenis' => ['required', Rule::in(['persen', 'nominal'])],
            // Potongan selalu lebih kecil dari belanja minimal, jadi total tidak pernah nol.
            'nilai' => ['required', 'integer', 'min:1', $persen ? 'max:90' : 'lt:minimal'],
            'maks_diskon' => ['nullable', 'integer', 'min:500', 'max:1000000'],
            'minimal' => ['required', 'integer', 'min:1000', 'max:1000000'],
            'mulai' => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:mulai', 'after_or_equal:today'],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'sekali' => ['nullable', 'boolean'],
        ]);
        $data['sekali'] = $request->boolean('sekali');
        if (! $persen) {
            $data['maks_diskon'] = null;
        }
        $kios->promo()->create($data);

        return back()->with('info', 'Promo '.$data['kode'].' dibuat.');
    }

    public function aktif(Request $request, Promo $promo)
    {
        abort_unless($promo->kios_id === $request->user()->kios->id, 404);
        $promo->update(['aktif' => $this->tujuan($request, $promo->aktif)]);

        return back()->with('info', 'Promo '.$promo->kode.($promo->aktif ? ' dinyalakan.' : ' dihentikan.'));
    }
}
