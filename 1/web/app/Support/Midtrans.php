<?php

namespace App\Support;

use App\Models\Pesanan;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * QRIS otomatis lewat Midtrans Core API.
 * Status selalu ditanyakan langsung ke Midtrans, jadi pembayaran tidak bisa dipalsukan dari HP.
 */
class Midtrans
{
    public static function aktif(): bool
    {
        return filled(config('kantin.midtrans_key'));
    }

    /** Buat kode QR kalau belum ada, lalu cocokkan status bayar. Aman dipanggil berkali-kali. */
    public static function segarkan(Pesanan $pesanan, bool $paksa = false): void
    {
        if (! $pesanan->otomatis || $pesanan->status_bayar === 'lunas' || ! self::aktif()) {
            return;
        }
        // Pesanan yang batal tetap diperiksa sebentar, untuk pembayaran yang masuk di detik terakhir.
        if ($pesanan->status === 'batal' && (! $pesanan->midtrans_id || ($pesanan->dibatalkan_pada ?? $pesanan->updated_at)->lt(now()->subMinutes(30)))) {
            return;
        }
        // Paling sering sekali dalam 5 detik untuk tiap pesanan.
        if (! $paksa && ! Cache::add('midtrans-'.$pesanan->id, 1, 5)) {
            return;
        }

        try {
            $pesanan->midtrans_id ? self::cekStatus($pesanan) : self::buatQr($pesanan);
        } catch (Throwable $e) {
            // Gangguan Midtrans tidak boleh mematikan halaman; dicoba lagi pada pemeriksaan berikutnya.
            Log::warning('Midtrans: '.$e->getMessage(), ['pesanan' => $pesanan->id]);
        }

        $pesanan->refresh();
    }

    /** Matikan kode QR pesanan yang dibatalkan supaya tidak bisa dibayar lagi. */
    public static function matikan(Pesanan $pesanan): void
    {
        if (! $pesanan->midtrans_id || ! self::aktif()) {
            return;
        }
        try {
            self::http()->post('/v2/'.$pesanan->midtrans_id.'/expire');
        } catch (Throwable $e) {
            Log::warning('Midtrans: '.$e->getMessage(), ['pesanan' => $pesanan->id]);
        }
    }

    private static function buatQr(Pesanan $pesanan): void
    {
        $kunci = Cache::lock('midtrans-buat-'.$pesanan->id, 30);
        if (! $kunci->get()) {
            return;
        }

        try {
            if ($pesanan->fresh()->midtrans_id) {
                return;
            }
            $id = 'KCA-'.$pesanan->id.'-'.Str::lower(Str::random(8));
            $r = self::http()->post('/v2/charge', [
                'payment_type' => 'qris',
                'transaction_details' => ['order_id' => $id, 'gross_amount' => $pesanan->total],
                'qris' => ['acquirer' => 'gopay'],
            ])->throw()->json();

            $qr = collect($r['actions'] ?? [])->firstWhere('name', 'generate-qr-code')['url'] ?? null;
            if (($r['status_code'] ?? '') !== '201' || ! $qr) {
                throw new \RuntimeException('QR tidak dibuat: '.($r['status_message'] ?? 'tanpa keterangan'));
            }
            $pesanan->update(['midtrans_id' => $id, 'midtrans_qr' => $qr]);
        } finally {
            $kunci->release();
        }
    }

    private static function cekStatus(Pesanan $pesanan): void
    {
        $r = self::http()->get('/v2/'.$pesanan->midtrans_id.'/status')->throw()->json();
        $status = $r['transaction_status'] ?? '';

        DB::transaction(function () use ($pesanan, $r, $status) {
            $p = Pesanan::lockForUpdate()->findOrFail($pesanan->id);
            if ($p->status_bayar === 'lunas') {
                return; // Sudah dicatat permintaan lain. Jangan menimpa pengembalian yang mungkin sudah selesai.
            }

            if ($status === 'settlement') {
                // Nomor transaksi dan jumlah uang harus sama persis dengan pesanan.
                if (($r['order_id'] ?? '') === $p->midtrans_id && (int) round((float) ($r['gross_amount'] ?? 0)) === $p->total) {
                    // Uang yang masuk setelah pesanan batal harus dikembalikan.
                    $p->update(['status_bayar' => 'lunas', 'pengembalian' => $p->status === 'batal' ? 'perlu' : null]);
                } else {
                    Log::error('Midtrans: jumlah tidak cocok', ['pesanan' => $p->id]);
                }
            } elseif (in_array($status, ['expire', 'cancel', 'deny'], true) && $p->status === 'menunggu') {
                LayananPesanan::batalkan($p, 'Waktu pembayaran QRIS habis.');
            }
        });
    }

    private static function http(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('kantin.midtrans_url'), '/'))
            ->withBasicAuth(config('kantin.midtrans_key'), '')
            ->acceptJson()->asJson()->connectTimeout(4)->timeout(8);
    }
}
