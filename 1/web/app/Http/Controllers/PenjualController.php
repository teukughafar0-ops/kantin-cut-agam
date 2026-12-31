<?php

namespace App\Http\Controllers;

use App\Models\Kios;
use App\Models\KiosJadwal;
use App\Models\Pesanan;
use App\Support\LayananPesanan;
use App\Support\Midtrans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PenjualController extends Controller
{
    public function pesanan(Request $request)
    {
        $kios = $request->user()->kios;
        $tampil = in_array($request->query('tampil'), ['riwayat', 'pengembalian'], true) ? $request->query('tampil') : 'antrean';

        $pesanan = $kios->pesanan()->with(['pembeli', 'item', 'kios'])
            ->when($tampil === 'antrean', fn ($q) => $q->whereIn('status', ['menunggu', 'diproses', 'siap'])->orderBy('tanggal')->orderBy('nomor'))
            ->when($tampil === 'riwayat', fn ($q) => $q->whereDate('tanggal', today())->whereIn('status', ['selesai', 'batal'])->latest('nomor'))
            ->when($tampil === 'pengembalian', fn ($q) => $q->whereNotNull('pengembalian')->orderBy('pengembalian')->latest('id')->limit(50))
            ->get();
        $perluKembali = $kios->pesanan()->where('pengembalian', 'perlu')->count();

        return view('penjual.pesanan', compact('kios', 'pesanan', 'tampil', 'perluKembali') + ['tanda' => $this->tanda($kios)]);
    }

    public function cek(Request $request)
    {
        $kios = $request->user()->kios;
        $kios->pesanan()->where('otomatis', true)->where('status', 'menunggu')->where('status_bayar', 'belum')
            ->limit(10)->get()->each(fn ($p) => Midtrans::segarkan($p));

        return response()->json([
            'tanda' => $this->tanda($kios),
            // Dipakai untuk membunyikan tanda pesanan baru di semua halaman penjual.
            'perlu' => $kios->pesanan()->with('kios')->perluDitangani()->orderBy('id')->get()->map(fn ($p) => ['id' => $p->id, 'antrean' => $p->antrean()]),
        ]);
    }

    public function ubahStatus(Request $request, Pesanan $pesanan)
    {
        $kios = $request->user()->kios;
        abort_unless($pesanan->kios_id === $kios->id, 404);

        $data = $request->validate([
            'aksi' => ['required', Rule::in(LayananPesanan::AKSI)],
            'alasan' => ['nullable', 'string', 'max:150'],
        ]);

        LayananPesanan::aksiPenjual($pesanan, $data['aksi'], $data['alasan'] ?? null);

        return back();
    }

    public function kembalikan(Request $request, Pesanan $pesanan)
    {
        abort_unless($pesanan->kios_id === $request->user()->kios->id, 404);
        $data = $request->validate([
            'cara' => ['required', Rule::in(['tunai', 'transfer', 'tidak_masuk'])],
            'catatan' => ['nullable', 'string', 'max:150'],
        ]);
        LayananPesanan::kembalikanUang($pesanan, $data['cara'], $data['catatan'] ?? null);

        return back()->with('info', 'Pengembalian uang '.$pesanan->antrean().' dicatat.');
    }

    public function simpanJadwal(Request $request)
    {
        $request->validate([
            'ikut_jadwal' => ['nullable', 'boolean'],
            'hari' => ['array'],
            'hari.*.aktif' => ['nullable', 'boolean'],
            'hari.*.buka' => ['nullable', 'required_with:hari.*.aktif', 'date_format:H:i'],
            'hari.*.tutup' => ['nullable', 'required_with:hari.*.aktif', 'date_format:H:i', 'after:hari.*.buka'],
        ]);
        $kios = $request->user()->kios;
        $hari = collect($request->input('hari', []))->only(array_keys(KiosJadwal::HARI))->filter(fn ($h) => ! empty($h['aktif']));

        if ($request->boolean('ikut_jadwal') && $hari->isEmpty()) {
            return back()->withInput()->withErrors(['jadwal' => 'Pilih minimal satu hari buka.']);
        }

        DB::transaction(function () use ($kios, $hari, $request) {
            $kios->jadwal()->delete();
            $kios->jadwal()->createMany($hari->map(fn ($h, $no) => ['hari' => $no, 'buka' => $h['buka'], 'tutup' => $h['tutup']])->values()->all());
            $kios->update(['ikut_jadwal' => $request->boolean('ikut_jadwal')]);
        });

        return back()->with('info', 'Jam buka disimpan. '.$kios->fresh()->keteranganBuka().'.');
    }

    public function kios(Request $request)
    {
        return view('penjual.kios', ['kios' => $request->user()->kios]);
    }

    public function simpanKios(Request $request)
    {
        $kios = $request->user()->kios;
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60'],
            'deskripsi' => ['nullable', 'string', 'max:150'],
            'lokasi' => ['nullable', 'string', 'max:80'],
            'menit_masak' => ['required', 'integer', 'between:1,120'],
            'qris' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        unset($data['qris']);
        if ($request->hasFile('qris')) {
            $data['qris'] = simpanGambar($request->file('qris'), 'qris', $kios->qris);
        }
        $kios->update($data);

        return back()->with('info', 'Pengaturan kantin disimpan.');
    }

    public function bukaTutup(Request $request)
    {
        $kios = $request->user()->kios;
        $kios->update(['buka' => $this->tujuan($request, $kios->buka)]);

        return back()->with('info', $kios->buka ? $kios->keteranganBuka().'.' : 'Kantin ditutup. Pesanan baru tidak masuk.');
    }

    private function tanda(Kios $kios): string
    {
        return md5($kios->pesanan()->whereIn('status', ['menunggu', 'diproses', 'siap'])
            ->orderBy('id')->get()
            ->map(fn ($p) => [$p->id, $p->status, $p->status_bayar, $p->bisaDitandaiTidakDiambil()])->toJson());
    }
}
