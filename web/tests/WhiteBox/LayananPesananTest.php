<?php

namespace Tests\WhiteBox;

use App\Models\Pesanan;
use App\Models\User;
use App\Support\LayananPesanan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LayananPesananTest extends TestCase
{
    /** Jalankan dan kembalikan kolom galatnya, atau null kalau berhasil. */
    private function galat(callable $f): ?string
    {
        try {
            $f();
        } catch (ValidationException $e) {
            return array_key_first($e->errors());
        }

        return null;
    }

    public static function jalurBuat(): array
    {
        return [
            ['WB-LP-01', 'Jalur 1: kantin tutup', 'tutup', 'kios'],
            ['WB-LP-02', 'Jalur 2: QRIS tanpa gambar', 'tanpaqris', 'metode'],
            ['WB-LP-03', 'Jalur 3: batas pesanan tunai', 'tunai', 'metode'],
            ['WB-LP-04', 'Jalur 4: 2 kali tidak mengambil', 'pelanggar', 'metode'],
            ['WB-LP-05', 'Jalur 5: keranjang kosong', 'kosong', 'kios'],
            ['WB-LP-06', 'Jalur 6: menu bermasalah', 'habis', 'kios'],
            ['WB-LP-07', 'Jalur 7: promo tidak ditemukan', 'promoasing', 'promo'],
            ['WB-LP-08', 'Jalur 8: syarat promo kurang', 'promokurang', 'promo'],
            ['WB-LP-09', 'Jalur 9: berhasil tanpa promo', 'berhasil', null],
            ['WB-LP-10', 'Jalur 10: berhasil dengan promo', 'promo', null],
        ];
    }

    #[DataProvider('jalurBuat')]
    public function test_buat(string $id, string $masukan, string $jalur, ?string $harap): void
    {
        $this->kasus($id, 'LayananPesanan::buat', 'Jalur dasar', $masukan, $harap ? 'Galat pada '.$harap.', tidak ada data tersimpan' : 'Pesanan tersimpan, stok berkurang');
        $m = $this->menu(['harga' => 20000, 'stok' => 5]);
        $isi = [(string) $m->id => 2];
        $metode = 'tunai';
        $promo = null;
        switch ($jalur) {
            case 'tutup': $this->kios->update(['buka' => false]); break;
            case 'tanpaqris': $this->kios->update(['qris' => null]); $metode = 'qris'; break;
            case 'tunai': $this->pesanan([], $this->mahasiswa, $m); $this->pesanan([], $this->mahasiswa, $m); break;
            case 'pelanggar': foreach ([1, 2] as $x) { $this->pesanan(['status' => 'batal', 'tidak_diambil' => true], $this->mahasiswa, $m); } break;
            case 'kosong': $isi = []; break;
            case 'habis': $isi = [(string) $m->id => 6]; break;
            case 'promoasing': $promo = 999999; break;
            case 'promokurang': $promo = $this->promo(['minimal' => 50000])->id; break;
            case 'promo': $promo = $this->promo()->id; break;
        }
        $n = Pesanan::count();
        $stok = $m->fresh()->stok;
        $this->assertSame($harap, $this->galat(fn () => LayananPesanan::buat($this->mahasiswa, $this->kios, $isi, $metode, null, $promo)));
        $this->assertSame($n + ($harap ? 0 : 1), Pesanan::count());
        $this->assertSame($stok - ($harap ? 0 : 2), $m->fresh()->stok);
        if ($jalur === 'promo') {
            $this->assertSame([40000, 5000, 35000], array_values(Pesanan::latest('id')->first()->only(['subtotal', 'diskon', 'total'])));
        }
    }

    public function test_pelanggaran_lama_tidak_dihitung(): void
    {
        $this->kasus('WB-LP-11', 'LayananPesanan::periksaTunai', 'Nilai batas', '2 pelanggaran, 31 hari yang lalu', 'Tidak dihitung, boleh tunai');
        foreach ([1, 2] as $x) {
            $this->pesanan(['status' => 'batal', 'tidak_diambil' => true, 'tanggal' => '2026-12-06', 'nomor' => $x], $this->mahasiswa);
        }
        $this->assertNull($this->galat(fn () => $this->pesanan([], $this->mahasiswa)));
    }

    public function test_batal_mengembalikan_stok(): void
    {
        $this->kasus('WB-LP-12', 'LayananPesanan::batalkan', 'Aliran data (stok)', 'Stok 5, pesan 2, batal', 'Stok kembali 5');
        $m = $this->menu(['stok' => 5]);
        $p = $this->pesanan([], null, $m, 2);
        $this->assertSame(3, $m->fresh()->stok);
        LayananPesanan::batalOlehPembeli($p);
        $this->assertSame(5, $m->fresh()->stok);
    }

    public function test_batal_setelah_stok_baru_diatur(): void
    {
        $this->kasus('WB-LP-13', 'LayananPesanan::batalkan', 'Aliran data (stok)', 'Pesan 2 saat stok tanpa batas, penjual mengisi stok 10, lalu pesanan batal', 'Stok tetap 10, karena pesanan itu tidak pernah mengurangi stok');
        $m = $this->menu(['stok' => null]);
        $p = $this->pesanan([], null, $m, 2);
        $m->update(['stok' => 10]);
        LayananPesanan::batalOlehPembeli($p);
        $this->assertSame(10, $m->fresh()->stok);
    }

    public function test_tidak_diambil_stok_tetap(): void
    {
        $this->kasus('WB-LP-14', 'LayananPesanan::aksiPenjual', 'Aliran data (stok)', 'Stok 5, pesan 2, sudah dimasak, tidak diambil', 'Stok tetap 3 karena makanannya sudah dibuat');
        $m = $this->menu(['stok' => 5]);
        $p = $this->pesanan(['status' => 'siap', 'siap_pada' => '2027-01-06 09:00:00'], null, $m, 2);
        LayananPesanan::aksiPenjual($p, 'tidak_diambil');
        $this->assertSame(3, $m->fresh()->stok);
    }

    public static function jalurBukti(): array
    {
        return [
            ['WB-LP-20', 'QRIS, menunggu, belum bayar', 'qris', [], null], ['WB-LP-21', 'Metode tunai', 'tunai', [], 'bukti'],
            ['WB-LP-22', 'Sudah diperiksa', 'qris', ['status_bayar' => 'diperiksa'], 'bukti'], ['WB-LP-23', 'Sudah dibatalkan', 'qris', ['status' => 'batal'], 'bukti'],
            ['WB-LP-24', 'QRIS otomatis Midtrans', 'qris', ['otomatis' => true], 'bukti'],
        ];
    }

    #[DataProvider('jalurBukti')]
    public function test_kirim_bukti(string $id, string $masukan, string $metode, array $ubah, ?string $harap): void
    {
        $this->kasus($id, 'LayananPesanan::kirimBukti', 'Cakupan kondisi', $masukan, $harap ? 'Ditolak, berkas dihapus lagi' : 'Diterima, berkas tersimpan');
        $p = $this->pesanan($ubah, null, null, 1, $metode);
        $this->assertSame($harap, $this->galat(fn () => LayananPesanan::kirimBukti($p, $this->gambar())));
        $this->assertCount($harap ? 0 : 1, Storage::disk('local')->files('bukti'));
    }

    public function test_batal_setelah_bukti_dikirim(): void
    {
        $this->kasus('WB-LP-25', 'LayananPesanan::batalkan', 'Jalur dasar', 'Penjual membatalkan saat bukti sedang diperiksa', 'Tercatat perlu dikembalikan');
        $p = $this->pesanan(['status_bayar' => 'diperiksa'], null, null, 1, 'qris');
        LayananPesanan::aksiPenjual($p, 'batal', 'Bahan habis');
        $this->assertSame(['perlu', 'Bahan habis'], [$p->fresh()->pengembalian, $p->fresh()->alasan_batal]);
    }

    public function test_kembalikan_dua_kali(): void
    {
        $this->kasus('WB-LP-26', 'LayananPesanan::kembalikanUang', 'Jalur dasar', 'Dicatat dua kali', 'Yang kedua ditolak');
        $p = $this->pesanan(['status' => 'batal', 'status_bayar' => 'lunas', 'pengembalian' => 'perlu'], null, null, 1, 'qris');
        $this->assertNull($this->galat(fn () => LayananPesanan::kembalikanUang($p, 'tunai', 'ok')));
        $this->assertSame('cara', $this->galat(fn () => LayananPesanan::kembalikanUang($p, 'tunai', null)));
    }

    public static function jalurSandi(): array
    {
        return [['WB-SD-01', 'Email tidak ada', 'x@x.test', 'panjang123', 1], ['WB-SD-02', 'Sandi 7 karakter', 'admin@uji.test', 'pendek7', 1], ['WB-SD-03', 'Benar', 'admin@uji.test', 'panjang123', 0]];
    }

    #[DataProvider('jalurSandi')]
    public function test_perintah_sandi(string $id, string $masukan, string $email, string $sandi, int $kode): void
    {
        $this->kasus($id, 'Perintah kantin:sandi', 'Jalur dasar', $masukan, $kode ? 'Ditolak, kode keluar 1' : 'Sandi diganti, kode keluar 0');
        $perintah = $this->app->make(\Illuminate\Contracts\Console\Kernel::class)->all()['kantin:sandi'];
        $perintah->setLaravel($this->app);
        $uji = new \Symfony\Component\Console\Tester\CommandTester($perintah);
        $uji->setInputs([$sandi]);
        $this->assertSame($kode, $uji->execute(['email' => $email]));
        $this->assertSame($kode === 0, password_verify($sandi, User::firstWhere('email', 'admin@uji.test')->password));
    }
}
