<?php

namespace App\Http\Controllers;

use App\Models\Kios;
use App\Models\Menu;
use App\Support\Keranjang;
use App\Support\Terlaris;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class KeranjangController extends Controller
{
    public function index(Request $request)
    {
        $kelompok = Keranjang::perKios()->each(function ($g) {
            $g->kios = Kios::denganRingkasan()->with('jadwal')->find($g->kios->id);
            $g->promo = $g->kios->promo()->berlaku()->get();
        });

        return view('mahasiswa.keranjang', compact('kelompok') + [
            'saran' => $kelompok->isEmpty() ? $this->saran() : collect(),
            'favorit' => $request->user()->favorit()->pluck('menu.id')->all(),
            'isi' => [],
        ]);
    }

    /** Empat menu terlaris yang bisa langsung dipesan, untuk mengisi keranjang yang kosong. */
    private function saran()
    {
        $kios = Kios::utama();
        if (! $kios?->sedangBuka()) {
            return collect();
        }
        $terjual = Terlaris::peta();

        return $kios->menu()->with('grup.pilihan')->get()->filter(fn ($m) => $m->bisaDipesan())
            ->each(fn ($m) => $m->setRelation('kios', $kios))->sortByDesc(fn ($m) => $terjual[$m->id] ?? 0)->take(4);
    }

    /** Ubah jumlah satu baris. Angka nol menghapus baris itu. */
    public function atur(Request $request)
    {
        $data = $request->validate([
            'kunci' => ['required', 'string', 'regex:'.Keranjang::POLA_KUNCI],
            'jumlah' => ['required', 'integer', 'min:0', 'max:'.Keranjang::MAKS],
        ]);

        $menu = Menu::with(['kios.jadwal', 'grup.pilihan'])->findOrFail(Keranjang::menuId($data['kunci']));

        if ($data['jumlah'] > (Keranjang::isi()[$data['kunci']] ?? 0)) {
            $this->periksa($menu, $data['kunci'], (int) $data['jumlah']);
        }
        Keranjang::atur($data['kunci'], (int) $data['jumlah']);

        if ($request->expectsJson()) {
            $kelompok = Keranjang::perKios()->get($menu->kios_id);

            return response()->json([
                'semua' => Keranjang::jumlahItem(),
                'jumlahKios' => $kelompok->jumlah ?? 0,
                'totalKios' => rupiah($kelompok->total ?? 0),
            ]);
        }

        return back();
    }

    /** Tambah menu beserta pilihannya dari halaman pilih. */
    public function tambah(Request $request, Menu $menu)
    {
        $data = $request->validate([
            'grup' => ['array'],
            'grup.*' => ['array'],
            'grup.*.*' => ['integer'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:'.Keranjang::MAKS],
        ]);
        $menu->load(['kios.jadwal', 'grup.pilihan']);

        $kunci = Keranjang::kunci($menu->id, collect($data['grup'] ?? [])->flatten()->all());
        $jumlah = min(Keranjang::MAKS, (Keranjang::isi()[$kunci] ?? 0) + (int) $data['jumlah']);
        $this->periksa($menu, $kunci, $jumlah);
        Keranjang::atur($kunci, $jumlah);

        return redirect()->route('kantin')->with('info', $menu->nama.' masuk keranjang.');
    }

    private function periksa(Menu $menu, string $kunci, int $jumlah): void
    {
        if (! $menu->kios->bisaDipesan()) {
            throw ValidationException::withMessages(['menu' => $menu->kios->nama.' sedang tutup.']);
        }

        // Baris lain dari menu yang sama ikut dihitung supaya stok tidak terlewati.
        $isi = array_filter(Keranjang::isi(), fn ($k) => Keranjang::menuId((string) $k) === $menu->id && (string) $k !== $kunci, ARRAY_FILTER_USE_KEY);
        $isi[$kunci] = $jumlah;

        if ($masalah = Keranjang::uraikan($isi, collect([$menu]))->last()->masalah) {
            throw ValidationException::withMessages(['menu' => $masalah]);
        }
    }
}
