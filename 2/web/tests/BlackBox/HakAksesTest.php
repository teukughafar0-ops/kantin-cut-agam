<?php

namespace Tests\BlackBox;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    public static function dataHalaman(): array
    {
        $daftar = [
            ['/', 'mahasiswa'], ['/keranjang', 'mahasiswa'], ['/pesanan', 'mahasiswa'], ['/favorit', 'mahasiswa'],
            ['/penjual', 'penjual'], ['/penjual/pesanan', 'penjual'], ['/penjual/menu', 'penjual'], ['/penjual/menu/tambah', 'penjual'], ['/penjual/promo', 'penjual'],
            ['/penjual/ulasan', 'penjual'], ['/penjual/laporan', 'penjual'], ['/penjual/kantin', 'penjual'],
            ['/admin', 'admin'], ['/admin/kantin', 'admin'], ['/admin/pengguna', 'admin'], ['/admin/ulasan', 'admin'], ['/admin/laporan', 'admin'],
        ];
        $hasil = [];
        foreach ($daftar as $i => [$url, $pemilik]) {
            $hasil[] = [sprintf('BB-HA-%02d', $i + 1), $url, $pemilik];
        }

        return $hasil;
    }

    #[DataProvider('dataHalaman')]
    public function test_halaman_menurut_peran(string $id, string $url, string $pemilik): void
    {
        $this->kasus($id, 'Hak akses halaman', 'Tabel keputusan', $url.' dibuka tamu, mahasiswa, penjual, admin', 'Hanya terbuka untuk '.$pemilik);
        $this->menu();
        $this->get($url)->assertRedirect('/masuk');
        foreach (['mahasiswa', 'penjual', 'admin'] as $peran) {
            $r = $this->actingAs($this->$peran)->get($url);
            $peran === $pemilik ? $r->assertOk() : $r->assertRedirect();
        }
    }

    public static function dataMilikOrang(): array
    {
        return [
            ['BB-HA-20', 'get', '/pesanan/%d', 'mahasiswa'], ['BB-HA-21', 'get', '/pesanan/%d/struk', 'mahasiswa'], ['BB-HA-22', 'get', '/pesanan/%d/bukti', 'mahasiswa'],
            ['BB-HA-23', 'post', '/pesanan/%d/batal', 'mahasiswa'], ['BB-HA-24', 'post', '/pesanan/%d/bukti', 'mahasiswa'], ['BB-HA-25', 'post', '/pesanan/%d/ulas', 'mahasiswa'],
            ['BB-HA-26', 'post', '/pesanan/%d/ulang', 'mahasiswa'], ['BB-HA-27', 'post', '/penjual/pesanan/%d', 'penjual'], ['BB-HA-28', 'post', '/penjual/pesanan/%d/kembalikan', 'penjual'],
        ];
    }

    #[DataProvider('dataMilikOrang')]
    public function test_pesanan_orang_lain(string $id, string $cara, string $url, string $peran): void
    {
        $this->kasus($id, 'Hak akses data', 'Tebakan galat', strtoupper($cara).' '.str_replace('%d', '{nomor}', $url).' untuk pesanan yang bukan miliknya', 'Tidak ditemukan (404)');
        $p = $this->pesanan();
        $orang = $peran === 'mahasiswa' ? $this->mahasiswa : tap($this->akun('penjual'), fn ($u) => $u->kios()->create(['nama' => 'Lain', 'kode' => 'B', 'warna' => 'hijau', 'aktif' => false]))->fresh();
        $this->actingAs($orang)->$cara(sprintf($url, $p->id), $cara === 'post' ? ['aksi' => 'batal', 'cara' => 'tunai', 'bintang' => 5] : [])->assertNotFound();
        $this->assertSame('menunggu', $p->fresh()->status);
    }

    public function test_api_tanpa_token(): void
    {
        $this->kasus('BB-HA-30', 'Hak akses API', 'Partisi ekuivalen', 'Memanggil /api/kios tanpa token', 'Ditolak 401 dalam bentuk JSON');
        $this->get('/api/kios')->assertUnauthorized()->assertJsonStructure(['message']);
    }

    public function test_api_salah_peran(): void
    {
        $this->kasus('BB-HA-31', 'Hak akses API', 'Partisi ekuivalen', 'Mahasiswa memanggil /api/penjual/antrean', 'Ditolak 403');
        $this->token($this->mahasiswa)->getJson('/api/penjual/antrean')->assertForbidden();
    }

    public function test_admin_lewat_api(): void
    {
        $this->kasus('BB-HA-32', 'Hak akses API', 'Partisi ekuivalen', 'Admin masuk lewat aplikasi Flutter', 'Ditolak dengan penjelasan');
        $this->postJson('/api/masuk', ['email' => 'admin@uji.test', 'password' => 'rahasia123'])->assertStatus(422)->assertJsonValidationErrors('email');
    }
}
