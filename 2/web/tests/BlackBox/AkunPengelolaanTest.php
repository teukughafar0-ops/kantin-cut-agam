<?php

namespace Tests\BlackBox;

use App\Http\Middleware\AkunAktif;
use App\Models\Pesanan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AkunPengelolaanTest extends TestCase
{
    public static function dataNama(): array
    {
        return [['BB-PF-01', 'Nama kosong', '', false], ['BB-PF-02', 'Nama 100 huruf', str_repeat('a', 100), true], ['BB-PF-03', 'Nama 101 huruf', str_repeat('a', 101), false]];
    }

    #[DataProvider('dataNama')]
    public function test_ubah_nama(string $id, string $masukan, string $nama, bool $boleh): void
    {
        $this->kasus($id, 'Profil', 'Nilai batas', $masukan, $boleh ? 'Tersimpan' : 'Ditolak');
        $lama = $this->mahasiswa->nama;
        $r = $this->actingAs($this->mahasiswa)->post('/akun', ['nama' => $nama]);
        $boleh ? $r->assertSessionHasNoErrors() : $r->assertSessionHasErrors('nama');
        $this->assertSame($boleh ? $nama : $lama, $this->mahasiswa->fresh()->nama);
    }

    public function test_hanya_nama_yang_berubah(): void
    {
        $this->kasus('BB-PF-04', 'Profil', 'Tebakan galat', 'Mengirim peran=admin dan email baru bersama nama', 'Hanya nama yang berubah');
        $this->actingAs($this->mahasiswa)->post('/akun', ['nama' => 'Budi', 'peran' => 'admin', 'email' => 'x@x.test', 'nonaktif' => 1]);
        $this->assertSame(['Budi', 'mahasiswa', 'mahasiswa@uji.test', false], array_values($this->mahasiswa->fresh()->only(['nama', 'peran', 'email', 'nonaktif'])));
    }

    public function test_ringkasan(): void
    {
        $this->kasus('BB-PF-05', 'Profil', 'Partisi ekuivalen', '2 pesanan selesai (soto 3, teh 1), 1 batal, 1 milik orang lain', '2 pesanan, Rp35.000, paling sering soto');
        $soto = $this->menu(['nama' => 'Soto', 'harga' => 10000]);
        $teh = $this->menu(['nama' => 'Teh', 'harga' => 5000]);
        $this->pesanan(['status' => 'selesai'], $this->mahasiswa, $soto, 3);
        $this->pesanan(['status' => 'selesai'], $this->mahasiswa, $teh, 1);
        $this->pesanan(['status' => 'batal'], $this->mahasiswa, $teh, 9);
        $this->pesanan(['status' => 'selesai'], null, $teh, 9);
        $this->token($this->mahasiswa)->getJson('/api/akun')->assertExactJson(['ringkas' => ['pesanan' => 2, 'belanja' => 35000, 'hemat' => 0, 'andalan' => 'Soto']]);
        $this->postJson('/api/akun', ['nama' => 'Budi'])->assertJsonPath('user.nama', 'Budi');
        $this->actingAs($this->mahasiswa)->get('/akun')->assertSee('Rp35.000')->assertSee('Soto');
    }

    public function test_akun_baru_tanpa_pesanan(): void
    {
        $this->kasus('BB-PF-06', 'Profil', 'Partisi ekuivalen', 'Akun yang belum pernah memesan', 'Halaman terbuka dengan keterangan belum ada pesanan');
        $this->actingAs($this->mahasiswa)->get('/akun')->assertOk()->assertSee('Belum ada pesanan yang selesai');
    }

    public function test_nonaktifkan_akun(): void
    {
        $this->kasus('BB-NA-01', 'Nonaktifkan akun', 'Transisi keadaan', 'Admin menonaktifkan mahasiswa yang sedang masuk di web dan HP', 'Keduanya langsung keluar dan tidak bisa masuk lagi');
        $token = $this->mahasiswa->createToken('hp')->plainTextToken;
        $this->actingAs($this->admin)->post('/admin/pengguna/'.$this->mahasiswa->id.'/aktif')->assertSessionHas('info');
        $this->actingAs($this->mahasiswa->fresh())->get('/')->assertRedirect('/masuk')->assertSessionHasErrors(['email' => AkunAktif::PESAN]);
        $this->assertGuest('web');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/kios')->assertUnauthorized();
        $this->withoutToken()->postJson('/api/masuk', ['email' => 'mahasiswa@uji.test', 'password' => 'rahasia123'])->assertStatus(422)->assertJsonPath('errors.email.0', AkunAktif::PESAN);
        $this->app['auth']->shouldUse('web');
        $this->post('/masuk', ['email' => 'mahasiswa@uji.test', 'password' => 'rahasia123'])->assertSessionHasErrors(['email' => AkunAktif::PESAN]);
        $this->assertGuest('web');
    }

    public function test_sandi_salah_tidak_membocorkan_status(): void
    {
        $this->kasus('BB-NA-02', 'Nonaktifkan akun', 'Tebakan galat', 'Akun nonaktif, sandi salah', 'Pesannya sama dengan akun biasa');
        $this->mahasiswa->update(['nonaktif' => true]);
        $this->postJson('/api/masuk', ['email' => 'mahasiswa@uji.test', 'password' => 'salah1234'])->assertJsonPath('errors.email.0', 'Email atau kata sandi salah.');
    }

    public function test_aktifkan_lagi(): void
    {
        $this->kasus('BB-NA-03', 'Nonaktifkan akun', 'Transisi keadaan', 'Admin mengaktifkan lagi', 'Mahasiswa bisa masuk');
        $this->mahasiswa->update(['nonaktif' => true]);
        $this->actingAs($this->admin)->post('/admin/pengguna/'.$this->mahasiswa->id.'/aktif');
        $this->postJson('/api/masuk', ['email' => 'mahasiswa@uji.test', 'password' => 'rahasia123'])->assertOk();
    }

    public function test_penjual_dan_admin_tidak_bisa_dinonaktifkan(): void
    {
        $this->kasus('BB-NA-04', 'Nonaktifkan akun', 'Partisi ekuivalen', 'Menonaktifkan penjual atau admin', 'Tidak ditemukan (404), supaya kantin tidak terkunci');
        foreach ([$this->penjual, $this->admin] as $u) {
            $this->actingAs($this->admin)->post('/admin/pengguna/'.$u->id.'/aktif')->assertNotFound();
        }
    }

    public function test_nonaktifkan_oleh_bukan_admin(): void
    {
        $this->kasus('BB-NA-05', 'Nonaktifkan akun', 'Tebakan galat', 'Penjual mencoba menonaktifkan mahasiswa', 'Ditolak');
        $this->actingAs($this->penjual)->post('/admin/pengguna/'.$this->mahasiswa->id.'/aktif')->assertRedirect('/penjual');
        $this->assertFalse($this->mahasiswa->fresh()->nonaktif);
    }

    public function test_pesanan_yang_membunyikan_tanda(): void
    {
        $this->kasus('BB-LN-01', 'Tanda pesanan baru', 'Tabel keputusan', 'Tunai baru, QRIS belum bayar, QRIS diperiksa, QRIS lunas, sudah disiapkan', 'Hanya tunai baru, QRIS diperiksa, dan QRIS lunas yang berbunyi');
        $m = $this->menu();
        $this->pesanan([], null, $m);
        $this->pesanan([], null, $m, 1, 'qris');
        $this->pesanan(['status_bayar' => 'diperiksa'], null, $m, 1, 'qris');
        $this->pesanan(['status_bayar' => 'lunas'], null, $m, 1, 'qris');
        $this->pesanan(['status' => 'diproses'], null, $m);
        $this->assertSame(5, Pesanan::count());
        $r = $this->actingAs($this->penjual)->getJson('/penjual/pesanan/cek')->assertOk();
        $this->assertSame(['A-001', 'A-003', 'A-004'], array_column($r->json('perlu'), 'antrean'));
    }

    public function test_keranjang_kosong(): void
    {
        $this->kasus('BB-KR-32', 'Keranjang', 'Partisi ekuivalen', 'Keranjang kosong saat kantin buka dan saat tutup', 'Saat buka tampil saran menu yang tersedia, saat tutup tidak');
        $this->menu(['nama' => 'Soto']);
        $this->menu(['nama' => 'Rawon', 'tersedia' => false]);
        $this->actingAs($this->mahasiswa)->get('/keranjang')->assertSee('Yang paling sering dipesan')->assertSee('Soto')->assertDontSee('Rawon');
        $this->kios->update(['buka' => false]);
        $this->get('/keranjang')->assertOk()->assertDontSee('Yang paling sering dipesan');
    }

    public function test_foto_di_formulir_menu(): void
    {
        $this->kasus('BB-MN-23', 'Foto menu', 'Partisi ekuivalen', 'Membuka Ubah menu dengan foto dan tanpa foto', 'Foto yang dipakai terlihat; tanpa foto ada keterangannya');
        $a = $this->menu(['foto' => 'img/menu/bakso.jpg']);
        $b = $this->menu();
        $this->actingAs($this->penjual)->get('/penjual/menu/'.$a->id)->assertSee('img/menu/bakso.jpg')->assertSee('Masih gambar contoh');
        $this->get('/penjual/menu/'.$b->id)->assertSee('Belum ada foto');
    }
}
