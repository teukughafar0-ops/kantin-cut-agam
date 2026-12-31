<?php

namespace Tests\WhiteBox;

use App\Models\Pesanan;
use App\Support\LayananPesanan;
use App\Support\Midtrans;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Server Midtrans diganti tiruan, jadi tidak ada uang sungguhan dan tidak perlu internet. */
class MidtransTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['kantin.midtrans_key' => 'kunci-uji']);
    }

    private function qris(array $ubah = []): Pesanan
    {
        Http::fake(['*/v2/charge' => Http::response(['status_code' => '201', 'actions' => [['name' => 'generate-qr-code', 'url' => 'https://midtrans.uji/qr.png']]])]);

        return $this->pesanan($ubah, $this->mahasiswa, $this->menu(['stok' => 5]), 1, 'qris');
    }

    private function balas(array|int $isi): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        Http::fake(['*' => is_int($isi) ? Http::response([], $isi) : Http::response($isi)]);
        Cache::flush();
    }

    public function test_buat_qr(): void
    {
        $this->kasus('WB-MT-01', 'Midtrans::buatQr', 'Jalur dasar', 'Midtrans membalas 201', 'Kode QR tersimpan di pesanan');
        $p = $this->qris();
        $this->assertTrue($p->otomatis);
        $this->assertSame('https://midtrans.uji/qr.png', $p->gambarQris());
        $this->assertStringStartsWith('KCA-'.$p->id.'-', $p->midtrans_id);
    }

    public static function jalurGagal(): array
    {
        return [['WB-MT-02', 'Midtrans membalas 500', 500], ['WB-MT-03', 'Midtrans membalas tanpa QR', ['status_code' => '400', 'status_message' => 'ditolak']]];
    }

    #[DataProvider('jalurGagal')]
    public function test_midtrans_gagal(string $id, string $masukan, array|int $balasan): void
    {
        $this->kasus($id, 'Midtrans::segarkan', 'Jalur dasar', $masukan, 'Pesanan tetap masuk, QR dicoba lagi nanti');
        $this->balas($balasan);
        $p = $this->pesanan([], null, null, 1, 'qris');
        $this->assertSame([null, 'menunggu'], [$p->midtrans_id, $p->status]);
    }

    public static function jalurStatus(): array
    {
        return [
            ['WB-MT-10', 'pending', 'pending', 0, 'menunggu', 'belum'],
            ['WB-MT-11', 'settlement, jumlah cocok', 'settlement', 0, 'menunggu', 'lunas'],
            ['WB-MT-12', 'settlement, jumlah kurang Rp1', 'settlement', -1, 'menunggu', 'belum'],
            ['WB-MT-13', 'expire', 'expire', 0, 'batal', 'belum'],
            ['WB-MT-14', 'deny', 'deny', 0, 'batal', 'belum'],
        ];
    }

    #[DataProvider('jalurStatus')]
    public function test_cek_status(string $id, string $masukan, string $status, int $selisih, string $jadi, string $bayar): void
    {
        $this->kasus($id, 'Midtrans::cekStatus', 'Jalur dasar', 'Status Midtrans '.$masukan, 'Pesanan '.$jadi.', pembayaran '.$bayar);
        $p = $this->qris();
        $this->balas(['order_id' => $p->midtrans_id, 'transaction_status' => $status, 'gross_amount' => ($p->total + $selisih).'.00']);
        Midtrans::segarkan($p);
        $this->assertSame([$jadi, $bayar], [$p->status, $p->status_bayar]);
        $this->assertSame($jadi === 'batal' ? 5 : 4, $p->item[0]->fresh()->menu_id ? \App\Models\Menu::find($p->item[0]->menu_id)->stok : null);
    }

    public function test_bayar_setelah_batal(): void
    {
        $this->kasus('WB-MT-15', 'Midtrans::cekStatus', 'Jalur dasar', 'Uang masuk beberapa detik setelah pesanan batal', 'Tercatat lunas dan perlu dikembalikan');
        $p = $this->qris(['status' => 'batal']);
        $this->balas(['order_id' => $p->midtrans_id, 'transaction_status' => 'settlement', 'gross_amount' => (string) $p->total]);
        Midtrans::segarkan($p);
        $this->assertSame(['lunas', 'perlu'], [$p->status_bayar, $p->pengembalian]);
    }

    public function test_batal_lama_tidak_diperiksa(): void
    {
        $this->kasus('WB-MT-16', 'Midtrans::segarkan', 'Jalur dasar', 'Pesanan batal lebih dari 30 menit lalu', 'Midtrans tidak dihubungi lagi');
        $p = $this->qris(['status' => 'batal']);
        $this->balas([]);
        $this->travel(31)->minutes();
        Midtrans::segarkan($p->fresh());
        Http::assertNothingSent();
    }

    public function test_dibatasi_lima_detik(): void
    {
        $this->kasus('WB-MT-17', 'Midtrans::segarkan', 'Cakupan cabang', 'Dipanggil 3 kali beruntun', 'Midtrans hanya dihubungi 1 kali');
        $p = $this->qris();
        $this->balas(['transaction_status' => 'pending']);
        foreach ([1, 2, 3] as $x) {
            Midtrans::segarkan($p);
        }
        Http::assertSentCount(1);
    }

    public function test_batal_saat_uang_sudah_masuk(): void
    {
        $this->kasus('WB-MT-18', 'LayananPesanan::batalOlehPembeli', 'Jalur dasar', 'Pembeli membayar lalu menekan Batalkan', 'Pembatalan ditolak karena sudah lunas');
        $p = $this->qris();
        $this->balas(['order_id' => $p->midtrans_id, 'transaction_status' => 'settlement', 'gross_amount' => (string) $p->total]);
        try {
            LayananPesanan::batalOlehPembeli($p);
            $this->fail('Seharusnya ditolak');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertSame(['menunggu', 'lunas'], [$p->fresh()->status, $p->fresh()->status_bayar]);
        }
    }

    public function test_batal_mematikan_qr(): void
    {
        $this->kasus('WB-MT-19', 'Midtrans::matikan', 'Jalur dasar', 'Pesanan yang belum dibayar dibatalkan penjual', 'Perintah expire dikirim ke Midtrans');
        $p = $this->qris();
        $this->balas([]);
        LayananPesanan::aksiPenjual($p, 'batal');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), $p->midtrans_id.'/expire'));
    }

    public function test_notifikasi_palsu(): void
    {
        $this->kasus('WB-MT-20', 'PembayaranController::notifikasi', 'Tebakan galat', 'Orang lain mengirim notifikasi "sudah dibayar"', 'Status tetap ditanyakan ke Midtrans, pesanan belum lunas');
        $p = $this->qris();
        $this->balas(['order_id' => $p->midtrans_id, 'transaction_status' => 'pending']);
        $this->postJson('/api/midtrans/notifikasi', ['order_id' => $p->midtrans_id, 'transaction_status' => 'settlement'])->assertOk();
        $this->assertSame('belum', $p->fresh()->status_bayar);
    }
}
