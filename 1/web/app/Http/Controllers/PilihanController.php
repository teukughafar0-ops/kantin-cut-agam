<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\MenuGrup;
use App\Models\MenuPilihan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Penjual mengatur level pedas, tambahan, ukuran, dan sebagainya. */
class PilihanController extends Controller
{
    public function tambahGrup(Request $request, Menu $menu)
    {
        $this->pastikanMilik($request, $menu);
        $data = $request->validate([
            'nama_grup' => ['required', 'string', 'max:40'],
            'jenis' => ['required', Rule::in(['satu', 'banyak'])],
        ]);
        $menu->grup()->create(['nama' => $data['nama_grup'], 'jenis' => $data['jenis']]);

        return $this->kembali($menu, $data['nama_grup'].' dibuat. Sekarang isi pilihannya.');
    }

    public function hapusGrup(Request $request, MenuGrup $grup)
    {
        $this->pastikanMilik($request, $grup->menu);
        $grup->delete();

        return $this->kembali($grup->menu, $grup->nama.' dihapus.');
    }

    public function tambahPilihan(Request $request, MenuGrup $grup)
    {
        $this->pastikanMilik($request, $grup->menu);
        $request->merge(['harga_pilihan' => angkaRupiah($request->input('harga_pilihan'))]);
        $data = $request->validate([
            'nama_pilihan' => ['required', 'string', 'max:40'],
            'harga_pilihan' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);
        $grup->pilihan()->create(['nama' => $data['nama_pilihan'], 'harga' => $data['harga_pilihan'] ?? 0]);

        return $this->kembali($grup->menu, $data['nama_pilihan'].' ditambahkan.');
    }

    public function tersedia(Request $request, MenuPilihan $pilihan)
    {
        $this->pastikanMilik($request, $pilihan->grup->menu);
        $pilihan->update(['tersedia' => $this->tujuan($request, $pilihan->tersedia)]);

        return $this->kembali($pilihan->grup->menu, $pilihan->nama.($pilihan->tersedia ? ' tersedia lagi.' : ' ditandai habis.'));
    }

    public function hapusPilihan(Request $request, MenuPilihan $pilihan)
    {
        $this->pastikanMilik($request, $pilihan->grup->menu);
        $pilihan->delete();

        return $this->kembali($pilihan->grup->menu, $pilihan->nama.' dihapus.');
    }

    private function kembali(Menu $menu, string $pesan)
    {
        return redirect()->to(route('penjual.menu.ubah', $menu).'#pilihan')->with('info', $pesan);
    }

    private function pastikanMilik(Request $request, Menu $menu): void
    {
        abort_unless($menu->kios_id === $request->user()->kios->id, 404);
    }
}
