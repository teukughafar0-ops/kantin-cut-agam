<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\AkunController as AkunWeb;
use App\Http\Controllers\Controller;
use App\Models\Kios;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Support\Keranjang;
use App\Support\LayananPesanan;
use App\Support\Midtrans;
use App\Support\Sajian;
use App\Support\Terlaris;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MahasiswaController extends Controller
{
    public function kios(Request $request)
    {
        $terjual = Terlaris::peta();
        $favorit = $request->user()->favorit()->pluck('menu.id')->all();
        $kios = Kios::where('aktif', true)->denganRingkasan()->orderBy('id')->limit(1)
            ->with(['jadwal', 'promo' => fn ($q) => $q->berlaku(), 'menu' => fn ($q) => $q->orderBy('nama'), 'menu.grup.pilihan'])
            ->get();

        return response()->json(['kios' => $kios->map(fn ($k) => Sajian::kios($k) + [
            'antrean' => $k->antrean,
            'promo' => $k->promo->map(fn ($p) => Sajian::promo($p))->values(),
            'menu' => $k->menu->sortBy(fn ($m) => [! $m->bisaDipesan(), -($terjual[$m->id] ?? 0)])
                ->map(fn ($m) => Sajian::menu($m, $terjual, $favorit))->values(),
        ])]);
    }

    public function akun(Request $request)
    {
        return response()->json(['ringkas' => AkunWeb::ringkas($request->user())]);
    }

    public function ubahAkun(Request $request)
    {
        $request->user()->update($request->validate(['nama' => ['required', 'string', 'max:100']]));

        return response()->json(['user' => AkunController::bentuk($request->user())]);
    }

    public function ulasan(Kios $kios)
    {
        abort_unless($kios->aktif, 404);

        return response()->json(['ulasan' => $kios->ulasan()->tampil()->with('pembeli')->latest()->latest('id')->limit(50)->get()
            ->map(fn ($u) => Sajian::ulasan($u))]);
    }

    public function ulas(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilik($request, $pesanan);
        $data = $request->validate(['bintang' => ['required', 'integer', 'between:1,5'], 'komentar' => ['nullable', 'string', 'max:300']]);
        LayananPesanan::ulas($pesanan, (int) $data['bintang'], $data['komentar'] ?? null);

        return response()->json(['pesanan' => Sajian::pesanan($pesanan->fresh())]);
    }

    public function favorit(Request $request, Menu $menu)
    {
        return response()->json(['favorit' => $request->user()->favorit()->toggle($menu->id)['attached'] !== []]);
    }

    public function pesan(Request $request, Kios $kios)
    {
        $data = $request->validate([
            'metode' => ['required', Rule::in(['tunai', 'qris'])],
            'catatan' => ['nullable', 'string', 'max:200'],
            'promo' => ['nullable', 'integer'],
            'item' => ['required', 'array', 'min:1', 'max:50'],
            'item.*.kunci' => ['required', 'string', 'distinct', 'regex:'.Keranjang::POLA_KUNCI],
            'item.*.jumlah' => ['required', 'integer', 'min:1', 'max:'.Keranjang::MAKS],
        ]);

        $isi = collect($data['item'])->mapWithKeys(fn ($i) => [$i['kunci'] => (int) $i['jumlah']])->all();
        $pesanan = LayananPesanan::buat($request->user(), $kios, $isi, $data['metode'], $data['catatan'] ?? null, $data['promo'] ?? null);

        return response()->json(['pesanan' => Sajian::pesanan($pesanan)], 201);
    }

    public function pesanan(Request $request)
    {
        $pesanan = $request->user()->pesanan()->with(['kios', 'item', 'ulasan'])->latest('id')->limit(50)->get();

        return response()->json(['pesanan' => $pesanan->map(fn ($p) => Sajian::pesanan($p))]);
    }

    /** Dibaca layanan latar di HP untuk membunyikan notifikasi. */
    public function pantau(Request $request)
    {
        $pesanan = $request->user()->pesanan()->with('kios')
            ->where(fn ($q) => $q->whereIn('status', ['menunggu', 'diproses', 'siap'])
                ->orWhere(fn ($q) => $q->where('status', 'batal')->where('dibatalkan_pada', '>=', now()->subMinutes(10))))
            ->whereDate('tanggal', '>=', today()->subDay())->latest('id')->limit(10)->get();
        $pesanan->each(fn ($p) => Midtrans::segarkan($p));

        return response()->json(['pesanan' => $pesanan->map(fn ($p) => [
            'id' => $p->id,
            'antrean' => $p->antrean(),
            'kios' => $p->kios->nama,
            'status' => $p->status,
            'label' => $p->labelStatus(),
            'bayar' => $p->status_bayar,
            'alasan' => $p->alasan_batal,
        ])]);
    }

    public function detail(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilik($request, $pesanan);
        Midtrans::segarkan($pesanan);

        return response()->json(['pesanan' => Sajian::pesanan($pesanan)]);
    }

    public function bukti(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilik($request, $pesanan);
        $request->validate(['bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);
        LayananPesanan::kirimBukti($pesanan, $request->file('bukti'));

        return response()->json(['pesanan' => Sajian::pesanan($pesanan->fresh())]);
    }

    public function batal(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilik($request, $pesanan);
        LayananPesanan::batalOlehPembeli($pesanan);

        return response()->json(['pesanan' => Sajian::pesanan($pesanan->fresh())]);
    }

    private function pastikanMilik(Request $request, Pesanan $pesanan): void
    {
        abort_unless($pesanan->user_id === $request->user()->id, 404);
    }
}
