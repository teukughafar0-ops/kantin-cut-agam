<?php

namespace Tests\BlackBox;

use App\Models\Pesanan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KeranjangTest extends TestCase
{
    public static function dataJumlah(): array
    {
        return [
            ['BB-KR-01', 'Nilai batas', 'Jumlah -1', 'Ditolak', -1, null, 0],
            ['BB-KR-02', 'Nilai batas', 'Jumlah 0', 'Baris dihapus', 0, null, 0],
            ['BB-KR-03', 'Nilai batas', 'Jumlah 1', 'Diterima', 1, null, 1],
            ['BB-KR-04', 'Nilai batas', 'Jumlah 20', 'Diterima', 20, null, 20],
            ['BB-KR-05', 'Nilai batas', 'Jumlah 21', 'Ditolak', 21, null, 0],
            ['BB-KR-06', 'Partisi ekuivalen', 'Jumlah "abc"', 'Ditolak', 'abc', null, 0],
            ['BB-KR-07', 'Partisi ekuivalen', 'Jumlah 1,5', 'Ditolak', '1.5', null, 0],
            ['BB-KR-08', 'Nilai batas', 'Stok 5, pesan 4', 'Diterima', 4, 5, 4],
            ['BB-KR-09', 'Nilai batas', 'Stok 5, pesan 5', 'Diterima', 5, 5, 5],
            ['BB-KR-10', 'Nilai batas', 'Stok 5, pesan 6', 'Ditolak', 6, 5, 0],
            ['BB-KR-11', 'Nilai batas', 'Stok 0, pesan 1', 'Ditolak', 1, 0, 0],
        ];
    }

    #[DataProvider('dataJumlah')]
    public function test_jumlah(string $id, string $teknik, string $masukan, string $harapan, mixed $jumlah, ?int $stok, int $isi): void
    {
        $this->kasus($id, 'Keranjang', $teknik, $masukan, $harapan);
        $m = $this->menu(['stok' => $stok]);
        $this->actingAs($this->mahasiswa)->post('/keranjang', ['kunci' => (string) $m->id, 'jumlah' => $jumlah]);
        $this->assertSame($isi, array_sum(session('keranjang', [])));
    }

    public static function dataPilihan(): array
    {
        return [
            ['BB-KR-20', 'Tidak memilih level yang wajib', 'Ditolak', [], false],
            ['BB-KR-21', 'Memilih satu level', 'Diterima', ['L1'], true],
            ['BB-KR-22', 'Memilih dua level sekaligus', 'Ditolak', ['L1', 'L2'], false],
            ['BB-KR-23', 'Satu level dan dua tambahan', 'Diterima', ['L2', 'Keju', 'Telur'], true],
            ['BB-KR-24', 'Pilihan milik menu lain', 'Ditolak', ['L1', 'lain'], false],
            ['BB-KR-25', 'Pilihan yang ditandai habis', 'Ditolak', ['L1', 'Habis'], false],
        ];
    }

    #[DataProvider('dataPilihan')]
    public function test_pilihan(string $id, string $masukan, string $harapan, array $pilih, bool $boleh): void
    {
        $this->kasus($id, 'Pilihan menu', 'Tabel keputusan', $masukan, $harapan);
        $m = $this->menu(['nama' => 'Geprek'], ['Level' => ['satu', ['L1' => 0, 'L2' => 1000]], 'Tambahan' => ['banyak', ['Keju' => 4000, 'Telur' => 3000, 'Habis' => 0]]]);
        $lain = $this->menu(['nama' => 'Lain'], ['Ukuran' => ['satu', ['lain' => 0]]]);
        $semua = $m->grup->flatMap->pilihan->concat($lain->grup->flatMap->pilihan)->keyBy('nama');
        $semua['Habis']->update(['tersedia' => false]);
        $r = $this->actingAs($this->mahasiswa)->post('/pilih/'.$m->id, ['jumlah' => 1, 'grup' => [array_map(fn ($n) => $semua[$n]->id, $pilih)]]);
        $boleh ? $r->assertSessionHasNoErrors() : $r->assertSessionHasErrors('menu');
        $this->assertCount($boleh ? 1 : 0, session('keranjang', []));
    }

    public function test_menu_dihapus_saat_di_keranjang(): void
    {
        $this->kasus('BB-KR-30', 'Keranjang', 'Tebakan galat', 'Penjual menghapus menu yang masih ada di keranjang mahasiswa', 'Keranjang kosong dan angka di menu Keranjang hilang');
        $m = $this->menu();
        $this->actingAs($this->mahasiswa)->post('/keranjang', ['kunci' => (string) $m->id, 'jumlah' => 2]);
        $m->delete();
        $this->get('/keranjang')->assertOk()->assertSee('Keranjang masih kosong')->assertDontSee('data-lencana>2', false);
        $this->assertSame(0, array_sum(session('keranjang', [])));
    }

    public function test_harga_berubah(): void
    {
        $this->kasus('BB-KR-31', 'Keranjang', 'Tebakan galat', 'Harga naik setelah menu masuk keranjang', 'Keranjang dan pesanan memakai harga terbaru');
        $m = $this->menu(['harga' => 10000]);
        $this->actingAs($this->mahasiswa)->post('/keranjang', ['kunci' => (string) $m->id, 'jumlah' => 2]);
        $m->update(['harga' => 12000]);
        $this->get('/keranjang')->assertSee('Rp24.000');
        $this->post('/pesan/'.$this->kios->id, ['metode' => 'tunai']);
        $this->assertSame(24000, Pesanan::first()->total);
    }

    public static function dataCari(): array
    {
        return [
            ['BB-KT-01', '/?cari=ayam', 'Kata cari biasa', 'Halaman terbuka', 'mahasiswa'],
            ['BB-KT-02', '/?cari=%3Cscript%3Ealert(1)%3C/script%3E', 'Kata cari berisi kode HTML', 'Tampil sebagai teks biasa', 'mahasiswa'],
            ['BB-KT-03', '/?cari[]=ayam', 'Kata cari dikirim sebagai larik', 'Halaman tetap terbuka', 'mahasiswa'],
            ['BB-KT-04', '/admin/pengguna?cari=100%25', 'Kata cari berisi tanda persen', 'Halaman terbuka', 'admin'],
            ['BB-KT-05', '/admin/pengguna?cari[]=x', 'Kata cari dikirim sebagai larik', 'Halaman tetap terbuka', 'admin'],
        ];
    }

    #[DataProvider('dataCari')]
    public function test_cari(string $id, string $url, string $masukan, string $harapan, string $peran): void
    {
        $this->kasus($id, 'Pencarian', 'Tebakan galat', $masukan, $harapan);
        $this->menu();
        $this->actingAs($this->$peran)->get($url)->assertOk()->assertDontSee('<script>alert(1)', false);
    }

    public function test_favorit(): void
    {
        $this->kasus('BB-KT-06', 'Favorit', 'Transisi keadaan', 'Tekan hati dua kali', 'Masuk favorit, lalu keluar lagi');
        $m = $this->menu();
        $this->token($this->mahasiswa)->postJson('/api/favorit/'.$m->id)->assertJson(['favorit' => true]);
        $this->postJson('/api/favorit/'.$m->id)->assertJson(['favorit' => false]);
    }

    public function test_menu_dari_penjual_ditampilkan_aman(): void
    {
        $this->kasus('BB-KT-07', 'Daftar menu', 'Tebakan galat', 'Nama menu berisi kode HTML', 'Tampil sebagai teks biasa');
        $this->menu(['nama' => '<img src=x onerror=alert(1)>']);
        $this->actingAs($this->mahasiswa)->get('/')->assertOk()->assertDontSee('<img src=x', false);
    }
}
