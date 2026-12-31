<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Dipakai penjual dan admin. Yang dihitung hanya pesanan selesai. */
class LaporanController extends Controller
{
    public function index(Request $request)
    {
        return view('laporan', $this->data($request));
    }

    /** Laporan yang sama dalam bentuk JSON untuk aplikasi Flutter. */
    public function api(Request $request)
    {
        $d = $this->data($request);

        return response()->json([
            'dari' => $d['dari']->toDateString(),
            'sampai' => $d['sampai']->toDateString(),
            'omzet' => (int) $d['ringkas']->omzet,
            'pesanan' => (int) $d['ringkas']->pesanan,
            'tunai' => (int) ($d['metode']['tunai'] ?? 0),
            'qris' => (int) ($d['metode']['qris'] ?? 0),
            'tidak_diambil' => (int) $d['tidakDiambil']->jumlah,
            'nilai_tidak_diambil' => (int) $d['tidakDiambil']->nilai,
            'diskon' => (int) $d['ringkas']->diskon,
            'jam' => $d['jam']->map(fn ($n, $jam) => ['jam' => (int) $jam, 'pesanan' => (int) $n])->sortBy('jam')->values(),
            'harian' => $d['grafik']->map(fn ($g) => ['tanggal' => $g['tanggal']->toDateString(), 'omzet' => $g['omzet']])->values(),
            'terlaris' => $d['terlaris']->map(fn ($t) => ['nama' => $t->nama_menu, 'terjual' => (int) $t->terjual])->values(),
        ]);
    }

    private function data(Request $request): array
    {
        [$dari, $sampai] = $this->rentang($request);
        $kios = $request->user()->kios;
        $dasar = $this->dasar($request, $dari, $sampai);

        $ringkas = (clone $dasar)->selectRaw('COUNT(*) as pesanan, COALESCE(SUM(total), 0) as omzet, COALESCE(SUM(diskon), 0) as diskon')->toBase()->first();
        $jam = (clone $dasar)->selectRaw('HOUR(created_at) as jam, COUNT(*) as n')->groupBy('jam')->toBase()->pluck('n', 'jam');
        $metode = (clone $dasar)->selectRaw('metode, SUM(total) as omzet')->groupBy('metode')->toBase()->pluck('omzet', 'metode');
        $harian = (clone $dasar)->selectRaw('tanggal, SUM(total) as omzet')->groupBy('tanggal')->toBase()->pluck('omzet', 'tanggal');

        $grafik = collect(CarbonPeriod::create($dari, $sampai))
            ->map(fn ($t) => ['tanggal' => $t->copy(), 'omzet' => (int) ($harian[$t->toDateString()] ?? 0)]);

        $terlaris = DB::table('pesanan_item')
            ->join('pesanan', 'pesanan.id', '=', 'pesanan_item.pesanan_id')
            ->where('pesanan.status', 'selesai')
            ->whereBetween('pesanan.tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->when($kios, fn ($q) => $q->where('pesanan.kios_id', $kios->id))
            ->selectRaw('pesanan_item.nama_menu, SUM(pesanan_item.jumlah) as terjual, SUM(pesanan_item.subtotal) as omzet')
            ->groupBy('pesanan_item.nama_menu')
            ->orderByDesc('terjual')->orderBy('pesanan_item.nama_menu')->limit(8)->get();

        $tidakDiambil = Pesanan::where('tidak_diambil', true)->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->when($kios, fn ($q) => $q->where('kios_id', $kios->id))
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(total), 0) as nilai')->toBase()->first();

        $perluKembali = Pesanan::where('pengembalian', 'perlu')->when($kios, fn ($q) => $q->where('kios_id', $kios->id))
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(total), 0) as nilai')->toBase()->first();

        return compact('kios', 'jam', 'perluKembali', 'tidakDiambil', 'dari', 'sampai', 'ringkas', 'metode', 'grafik', 'terlaris');
    }

    public function unduh(Request $request)
    {
        [$dari, $sampai] = $this->rentang($request);
        $query = $this->dasar($request, $dari, $sampai)->with(['kios', 'pembeli', 'item'])->orderBy('id');

        return response()->streamDownload(function () use ($query) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            // Titik koma dipakai supaya kolom langsung rapi di Excel berbahasa Indonesia.
            fputcsv($f, ['Tanggal', 'Antrean', 'Pembeli', 'Pesanan', 'Metode', 'Total'], ';', '"', '');
            foreach ($query->lazyById(200) as $p) {
                $baris = [
                    $p->tanggal->format('d/m/Y'), $p->antrean(), $p->pembeli->nama,
                    $p->item->map(fn ($i) => $i->jumlah.'x '.$i->nama_menu)->implode(', '),
                    $p->metode === 'qris' ? 'QRIS' : 'Tunai', $p->total,
                ];
                // Teks yang diawali tanda rumus dinetralkan agar tidak dijalankan Excel.
                fputcsv($f, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $baris), ';', '"', '');
            }
            fclose($f);
        }, 'laporan-'.$dari->toDateString().'-sampai-'.$sampai->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }

    private function rentang(Request $request): array
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);

        $sampai = isset($data['sampai']) ? Carbon::parse($data['sampai']) : today();
        $dari = isset($data['dari']) ? Carbon::parse($data['dari']) : $sampai->copy()->subDays(6);

        // Paling lama 1 tahun supaya halaman tetap ringan.
        if ($dari->gt($sampai)) {
            $dari = $sampai->copy();
        }
        if ($dari->lt($sampai->copy()->subYear())) {
            $dari = $sampai->copy()->subYear();
        }

        return [$dari, $sampai];
    }

    private function dasar(Request $request, Carbon $dari, Carbon $sampai): Builder
    {
        $kios = $request->user()->kios;

        return $this->saring(Pesanan::query(), $dari, $sampai)->when($kios, fn ($q) => $q->where('kios_id', $kios->id));
    }

    private function saring(Builder $query, Carbon $dari, Carbon $sampai): Builder
    {
        return $query->where('status', 'selesai')->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()]);
    }
}
