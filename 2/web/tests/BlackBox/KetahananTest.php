<?php

namespace Tests\BlackBox;

use App\Models\Pesanan;
use App\Models\Ulasan;
use App\Support\LayananPesanan;
use App\Support\Midtrans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Keadaan yang jarang tetapi nyata: halaman lama, isian rusak, tombol tertekan dua kali, dan pesan galat. */
class KetahananTest extends TestCase
{
    public static function dataTombol(): array
    {
        return [
            ['BB-KH-01', 'buka kantin', 'penjual'], ['BB-KH-02', 'menu tersedia', 'penjual'], ['BB-KH-03', 'pilihan tersedia', 'penjual'],
            ['BB-KH-04', 'promo aktif', 'penjual'], ['BB-KH-05', 'ulasan disembunyikan', 'admin'], ['BB-KH-06', 'akun nonaktif', 'admin'],
        ];
    }

    #[DataProvider('dataTombol')]
    public function test_tombol_di_halaman_lama(string $id, string $tombol, string $peran): void
    {
        $this->kasus($id, 'Halaman lama', 'Transisi keadaan', 'Tombol "'.$tombol.'" ditekan dari dua halaman yang tulisannya sama', 'Hasilnya sesuai tulisan tombol, tidak berbalik lagi');
        $menu = $this->menu([], ['Level' => ['satu', ['Biasa' => 0]]]);
        $o = $menu->grup[0]->pilihan[0];
        $promo = $this->promo();
        $p = $this->pesanan(['status' => 'selesai'], $this->mahasiswa, $this->menu(['nama' => 'Es teh']));
        $u = Ulasan::create(['pesanan_id' => $p->id, 'user_id' => $p->user_id, 'kios_id' => $p->kios_id, 'bintang' => 1])->refresh();
        [$url, $model, $kolom] = [
            'buka kantin' => ['/penjual/kantin/buka', $this->kios, 'buka'],
            'menu tersedia' => ['/penjual/menu/'.$menu->id.'/tersedia', $menu, 'tersedia'],
            'pilihan tersedia' => ['/penjual/pilihan/'.$o->id.'/tersedia', $o, 'tersedia'],
            'promo aktif' => ['/penjual/promo/'.$promo->id.'/aktif', $promo, 'aktif'],
            'ulasan disembunyikan' => ['/admin/ulasan/'.$u->id, $u, 'disembunyikan'],
            'akun nonaktif' => ['/admin/pengguna/'.$this->mahasiswa->id.'/aktif', $this->mahasiswa, 'nonaktif'],
        ][$tombol];
        $tujuan = ! $model->fresh()->$kolom;
        $this->actingAs($this->$peran);
        foreach ([1, 2] as $_) {
            $this->post($url, ['jadi' => $tujuan ? '1' : '0'])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($tujuan, $model->fresh()->$kolom);
        }
        $this->post($url, ['jadi' => $tujuan ? '0' : '1']);
        $this->assertSame(! $tujuan, $model->fresh()->$kolom);
    }

    public function test_tombol_mengirim_tujuannya(): void
    {
        $this->kasus('BB-KH-07', 'Halaman lama', 'Partisi ekuivalen', 'Tulisan tombol dibandingkan dengan nilai yang dikirimnya', '"Tutup kantin" mengirim 0, "Buka kantin" mengirim 1');
        $this->actingAs($this->penjual)->get('/penjual')->assertSee('name="jadi" value="0">Tutup kantin', false);
        $this->kios->update(['buka' => false]);
        $this->actingAs($this->penjual->fresh())->get('/penjual/pesanan')->assertSee('name="jadi" value="1">Buka kantin', false);
    }

    public static function dataPesan(): array
    {
        return [
            ['BB-KH-10', 'get', '/api/pesanan/999999', 404, 'Data tidak ditemukan'], ['BB-KH-11', 'get', '/api/tidak-ada', 404, 'Data tidak ditemukan'],
            ['BB-KH-12', 'get', '/api/masuk', 405, 'Permintaan tidak dikenali'], ['BB-KH-13', 'get', '/api/saya', 401, 'Sesi berakhir'],
        ];
    }

    #[DataProvider('dataPesan')]
    public function test_pesan_galat_api(string $id, string $cara, string $url, int $kode, string $pesan): void
    {
        $this->kasus($id, 'Pesan galat', 'Tebakan galat', strtoupper($cara).' '.$url, 'Kode '.$kode.' dengan pesan "'.$pesan.'", tanpa istilah teknis');
        if ($kode !== 401) {
            $this->token($this->mahasiswa);
        }
        $isi = $this->json($cara, $url)->assertStatus($kode)->json('message');
        $this->assertStringContainsString($pesan, $isi);
    }

    public function test_menu_terhapus_saat_ditambah(): void
    {
        $this->kasus('BB-KH-14', 'Pesan galat', 'Tebakan galat', 'Tekan + pada menu yang baru saja dihapus penjual', 'Pesan yang bisa dimengerti pembeli');
        $m = $this->menu();
        $m->delete();
        $r = $this->actingAs($this->mahasiswa)->postJson('/keranjang', ['kunci' => (string) $m->id, 'jumlah' => 1])->assertNotFound();
        $this->assertSame('Data tidak ditemukan. Mungkin sudah dihapus.', $r->json('message'));
    }

    public function test_terlalu_sering_masuk(): void
    {
        $this->kasus('BB-KH-15', 'Pesan galat', 'Nilai batas', '11 kali masuk dalam satu menit lewat API', 'Percobaan ke-11 ditolak 429 dengan pesan bahasa Indonesia');
        for ($i = 1; $i <= 10; $i++) {
            $this->postJson('/api/masuk', ['email' => 'x@uji.test', 'password' => 'salah'])->assertStatus(422);
        }
        $r = $this->postJson('/api/masuk', ['email' => 'x@uji.test', 'password' => 'salah'])->assertStatus(429)->assertHeader('Retry-After');
        $this->assertStringContainsString('Tunggu satu menit', $r->json('message'));
    }

    public static function dataHalamanGalat(): array
    {
        return [['BB-KH-16', 405, 'Kembali ke halaman sebelumnya'], ['BB-KH-17', 413, 'Berkas terlalu besar'], ['BB-KH-18', 500, 'Server sedang bermasalah'], ['BB-KH-19', 503, 'Aplikasi sedang diperbarui']];
    }

    #[DataProvider('dataHalamanGalat')]
    public function test_halaman_galat(string $id, int $kode, string $tulisan): void
    {
        $this->kasus($id, 'Pesan galat', 'Partisi ekuivalen', 'Halaman web saat terjadi galat '.$kode, 'Halaman berbahasa Indonesia dengan tombol ke halaman utama');
        Route::get('/uji-galat', fn () => abort($kode))->middleware('web');
        $this->get('/uji-galat')->assertStatus($kode)->assertSee($tulisan)->assertSee('Ke halaman utama');
        $r = $this->getJson('/uji-galat')->assertStatus($kode);
        $this->assertStringNotContainsString('Error', $r->json('message'));
    }

    public function test_pesan_403_khusus_tetap(): void
    {
        $this->kasus('BB-KH-20', 'Pesan galat', 'Partisi ekuivalen', 'Mahasiswa memanggil API penjual', 'Pesan khusus 403 tidak tertimpa pesan umum');
        $this->token($this->mahasiswa)->getJson('/api/penjual/menu')->assertForbidden()->assertJson(['message' => 'Akun ini tidak punya akses ke bagian itu.']);
    }

    public static function dataRusak(): array
    {
        return [['BB-KH-21', "Bu\0di", 'Budi'], ['BB-KH-22', "Budi \xff\xfe", 'Budi ??'], ['BB-KH-23', 'Budi 😀 Çelik', 'Budi 😀 Çelik']];
    }

    #[DataProvider('dataRusak')]
    public function test_huruf_rusak(string $id, string $isi, string $jadi): void
    {
        $this->kasus($id, 'Isian rusak', 'Tebakan galat', 'Nama berisi '.['BB-KH-21' => 'karakter NUL', 'BB-KH-22' => 'huruf rusak', 'BB-KH-23' => 'emoji dan huruf asing'][$id], 'Disimpan bersih sebagai "'.$jadi.'", server tidak galat');
        $this->actingAs($this->mahasiswa)->post('/akun', ['nama' => $isi])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($jadi, $this->mahasiswa->fresh()->nama);
    }

    public function test_tanggal_berisi_nul(): void
    {
        $this->kasus('BB-KH-24', 'Isian rusak', 'Tebakan galat', 'Laporan dengan tanggal sampai berisi karakter NUL', 'Ditolak pemeriksaan isian, bukan galat server');
        $this->actingAs($this->penjual)->get('/penjual/laporan?dari=2027-01-01&sampai=a%00b')->assertSessionHasErrors('sampai');
    }

    public function test_sandi_lama_larik(): void
    {
        $this->kasus('BB-KH-25', 'Isian rusak', 'Tebakan galat', 'sandi_lama dikirim sebagai larik, lewat web dan API', 'Ditolak pemeriksaan isian, sandi tidak berubah');
        $isi = ['sandi_lama' => ['x' => 1], 'password' => 'sandibaru1', 'password_confirmation' => 'sandibaru1'];
        $this->actingAs($this->mahasiswa)->post('/sandi', $isi)->assertSessionHasErrors('sandi_lama');
        $this->token($this->mahasiswa)->postJson('/api/sandi', $isi)->assertStatus(422)->assertJsonValidationErrors('sandi_lama');
    }

    public function test_daftar_kalah_cepat(): void
    {
        $this->kasus('WB-KH-01', 'Serentak', 'Cakupan cabang', 'NIM yang sama masuk lebih dulu tepat setelah pemeriksaan isian lolos', 'Ditolak dengan pesan NIM sudah dipakai, bukan galat server');
        $sudah = false;
        \App\Models\User::creating(function ($u) use (&$sudah) {
            if (! $sudah) {
                $sudah = true;
                \DB::table('users')->insert(['nama' => 'Lain', 'nim' => 'B99', 'email' => 'lain@uji.test', 'password' => 'x', 'peran' => 'mahasiswa']);
            }
        });
        $this->postJson('/api/daftar', ['nama' => 'Baru', 'nim' => 'B99', 'email' => 'baru@uji.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertStatus(422)->assertJsonValidationErrors('nim');
        $this->assertSame(1, \App\Models\User::where('nim', 'B99')->count());
    }

    public function test_lunas_kedua_tidak_menimpa(): void
    {
        $this->kasus('WB-KH-02', 'Serentak', 'Cakupan cabang', 'Dua jawaban lunas Midtrans untuk pesanan batal yang uangnya sudah dikembalikan', 'Catatan pengembalian tetap selesai');
        config(['kantin.midtrans_key' => 'uji']);
        $p = $this->pesanan(['metode' => 'qris', 'otomatis' => true, 'midtrans_id' => 'KCA-1', 'status' => 'batal', 'dibatalkan_pada' => now()]);
        $lama = $p->fresh();
        Http::fake(['*' => Http::response(['transaction_status' => 'settlement', 'order_id' => 'KCA-1', 'gross_amount' => (string) $p->total])]);
        Midtrans::segarkan($p, paksa: true);
        $this->assertSame('perlu', $p->pengembalian);
        LayananPesanan::kembalikanUang($p, 'tunai', null);
        Midtrans::segarkan($lama, paksa: true);
        $this->assertSame('selesai', Pesanan::find($p->id)->pengembalian);
    }
}
