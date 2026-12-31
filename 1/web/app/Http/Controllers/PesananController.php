<?php

namespace App\Http\Controllers;

use App\Models\Kios;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Support\Keranjang;
use App\Support\LayananPesanan;
use App\Support\Midtrans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $pesanan = $request->user()->pesanan()->with(['kios', 'item', 'ulasan'])->latest('id')->paginate(15);

        return view('mahasiswa.pesanan', compact('pesanan'));
    }

    public function buat(Request $request, Kios $kios)
    {
        $data = $request->validate([
            'metode' => ['required', Rule::in(['tunai', 'qris'])],
            'catatan' => ['nullable', 'string', 'max:200'],
            'promo' => ['nullable', 'integer'],
        ]);

        $pesanan = LayananPesanan::buat($request->user(), $kios, Keranjang::isi(), $data['metode'], $data['catatan'] ?? null, isset($data['promo']) ? (int) $data['promo'] : null);
        Keranjang::hapusKios($kios->id);

        return redirect()->route('pesanan.detail', $pesanan);
    }

    public function detail(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilik($request, $pesanan);
        Midtrans::segarkan($pesanan);
        $pesanan->load(['kios', 'item', 'ulasan']);

        return view('mahasiswa.detail', compact('pesanan') + ['tanda' => $this->tanda($pesanan)]);
    }

    public function ulas(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilik($request, $pesanan);
        $data = $request->validate(['bintang' => ['required', 'integer', 'between:1,5'], 'komentar' => ['nullable', 'string', 'max:300']]);
        LayananPesanan::ulas($pesanan, (int) $data['bintang'], $data['komentar'] ?? null);

        return back()->with('info', 'Terima kasih, penilaianmu sudah terkirim.');
    }

    /** Masukkan lagi isi pesanan lama ke keranjang. Yang habis atau berubah dilewati. */
    public function ulang(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilik($request, $pesanan);
        $isi = $pesanan->item->whereNotNull('kunci')->pluck('jumlah', 'kunci')->all();
        $menu = Menu::with('grup.pilihan')->where('kios_id', $pesanan->kios_id)->whereIn('id', $pesanan->item->pluck('menu_id')->filter())->get();
        $bisa = Keranjang::uraikan($isi, $menu)->whereNull('masalah');
        $bisa->each(fn ($b) => Keranjang::atur($b->kunci, $b->jumlah));
        $lewat = $pesanan->item->count() - $bisa->count();

        if ($bisa->isEmpty()) {
            return back()->withErrors(['ulang' => 'Menu pesanan ini sedang habis atau sudah berubah.']);
        }

        return redirect()->route('keranjang')->with('info', $lewat ? $lewat.' menu dilewati karena habis atau sudah berubah.' : 'Pesanan lama dimasukkan ke keranjang.');
    }

    public function struk(Request $request, Pesanan $pesanan)
    {
        $user = $request->user();
        abort_unless($pesanan->user_id === $user->id || $pesanan->kios_id === $user->kios?->id, 404);

        return view('struk', ['pesanan' => $pesanan->load(['kios', 'item', 'pembeli'])]);
    }

    /** Dipanggil berkala oleh halaman detail; halaman dimuat ulang kalau tandanya berubah. */
    public function cek(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilik($request, $pesanan);

        Midtrans::segarkan($pesanan);

        return response()->json(['tanda' => $this->tanda($pesanan)]);
    }

    public function kirimBukti(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilik($request, $pesanan);
        $request->validate(['bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);

        LayananPesanan::kirimBukti($pesanan, $request->file('bukti'));

        return back()->with('info', 'Bukti bayar terkirim. Tunggu penjual memeriksanya.');
    }

    public function lihatBukti(Request $request, Pesanan $pesanan)
    {
        $user = $request->user();
        $boleh = $pesanan->user_id === $user->id || $pesanan->kios_id === $user->kios?->id;
        abort_unless($boleh && $pesanan->bukti_bayar && Storage::disk('local')->exists($pesanan->bukti_bayar), 404);

        return Storage::disk('local')->response($pesanan->bukti_bayar);
    }

    public function batal(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilik($request, $pesanan);

        LayananPesanan::batalOlehPembeli($pesanan);

        return back()->with('info', 'Pesanan dibatalkan.');
    }

    private function pastikanMilik(Request $request, Pesanan $pesanan): void
    {
        abort_unless($pesanan->user_id === $request->user()->id, 404);
    }

    private function tanda(Pesanan $pesanan): string
    {
        return $pesanan->status.'|'.$pesanan->status_bayar.'|'.$pesanan->midtrans_qr.'|'.$pesanan->pengembalian.'|'.$pesanan->antreanDiDepan();
    }
}
