<?php

namespace Tests\BlackBox;

use App\Models\PermintaanSandi;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AkunTest extends TestCase
{
    public static function dataDaftar(): array
    {
        $s = str_repeat('a', 255);

        return [
            ['BB-AK-01', 'Partisi ekuivalen', 'Semua isian benar', 'Akun dibuat, masuk ke halaman menu', [], null],
            ['BB-AK-02', 'Partisi ekuivalen', 'Nama kosong', 'Ditolak', ['nama' => ''], 'nama'],
            ['BB-AK-03', 'Nilai batas', 'Nama 100 huruf', 'Diterima', ['nama' => substr($s, 0, 100)], null],
            ['BB-AK-04', 'Nilai batas', 'Nama 101 huruf', 'Ditolak', ['nama' => substr($s, 0, 101)], 'nama'],
            ['BB-AK-05', 'Partisi ekuivalen', 'Email tanpa tanda @', 'Ditolak', ['email' => 'budi.kampus.ac.id'], 'email'],
            ['BB-AK-06', 'Partisi ekuivalen', 'Email sudah terdaftar', 'Ditolak', ['email' => 'mahasiswa@uji.test'], 'email'],
            ['BB-AK-07', 'Partisi ekuivalen', 'Email terdaftar, ditulis huruf besar', 'Ditolak', ['email' => 'MAHASISWA@UJI.TEST'], 'email'],
            ['BB-AK-08', 'Nilai batas', 'Kata sandi 7 karakter', 'Ditolak', ['password' => 'abcdefg', 'password_confirmation' => 'abcdefg'], 'password'],
            ['BB-AK-09', 'Nilai batas', 'Kata sandi 8 karakter', 'Diterima', ['password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'], null],
            ['BB-AK-10', 'Partisi ekuivalen', 'Ulangan kata sandi berbeda', 'Ditolak', ['password_confirmation' => 'bedaaaaaa'], 'password'],
            ['BB-AK-11', 'Partisi ekuivalen', 'NIM memakai simbol', 'Ditolak', ['nim' => '2321-0014'], 'nim'],
            ['BB-AK-12', 'Tebakan galat', 'Mengirim peran=admin diam-diam', 'Akun tetap mahasiswa', ['peran' => 'admin'], null],
            ['BB-AK-13', 'Tebakan galat', 'Nama dikirim sebagai larik', 'Ditolak, tidak galat', ['nama' => ['x']], 'nama'],
        ];
    }

    #[DataProvider('dataDaftar')]
    public function test_daftar(string $id, string $teknik, string $masukan, string $harapan, array $ubah, ?string $galat): void
    {
        $this->kasus($id, 'Daftar akun', $teknik, $masukan, $harapan);
        $r = $this->post('/daftar', $ubah + ['nama' => 'Budi', 'nim' => '23210099', 'email' => 'budi@uji.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123']);

        if ($galat) {
            $r->assertRedirect()->assertSessionHasErrors($galat);
            $this->assertGuest();
        } else {
            $r->assertRedirect('/');
            $this->assertAuthenticated();
            $this->assertSame('mahasiswa', User::latest('id')->first()->peran);
        }
    }

    public static function dataMasuk(): array
    {
        return [
            ['BB-AK-20', 'Partisi ekuivalen', 'Mahasiswa, sandi benar', 'Ke halaman menu', 'mahasiswa@uji.test', 'rahasia123', '/'],
            ['BB-AK-21', 'Partisi ekuivalen', 'Penjual, sandi benar', 'Ke dasbor penjual', 'penjual@uji.test', 'rahasia123', '/penjual'],
            ['BB-AK-22', 'Partisi ekuivalen', 'Admin, sandi benar', 'Ke dasbor admin', 'admin@uji.test', 'rahasia123', '/admin'],
            ['BB-AK-23', 'Partisi ekuivalen', 'Sandi salah', 'Ditolak', 'mahasiswa@uji.test', 'salah12345', null],
            ['BB-AK-24', 'Partisi ekuivalen', 'Email tidak terdaftar', 'Ditolak', 'siapa@uji.test', 'rahasia123', null],
            ['BB-AK-25', 'Partisi ekuivalen', 'Kolom kosong', 'Ditolak', '', '', null],
            ['BB-AK-26', 'Tebakan galat', "Email berisi ' OR 1=1 --", 'Ditolak', "' OR 1=1 --", 'x', null],
        ];
    }

    #[DataProvider('dataMasuk')]
    public function test_masuk(string $id, string $teknik, string $masukan, string $harapan, string $email, string $sandi, ?string $ke): void
    {
        $this->kasus($id, 'Masuk', $teknik, $masukan, $harapan);
        $r = $this->post('/masuk', ['email' => $email, 'password' => $sandi]);
        if ($ke) {
            $r->assertRedirect($ke);
            $this->assertAuthenticated();
        } else {
            $r->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_banyak_mahasiswa_satu_wifi(): void
    {
        $this->kasus('BB-AK-30', 'Masuk', 'Tebakan galat', '15 mahasiswa berbeda masuk dalam 1 menit dari Wi-Fi kampus yang sama', 'Semuanya berhasil masuk');
        for ($i = 0; $i < 15; $i++) {
            $u = $this->akun();
            $this->postJson('/api/masuk', ['email' => $u->email, 'password' => 'rahasia123'])->assertOk();
        }
    }

    public function test_tebak_sandi_dibatasi(): void
    {
        $this->kasus('BB-AK-31', 'Masuk', 'Tebakan galat', 'Menebak sandi satu akun 20 kali dalam 1 menit', 'Percobaan berikutnya diblokir (429)');
        $kode = [];
        for ($i = 0; $i < 20; $i++) {
            $kode[] = $this->postJson('/api/masuk', ['email' => 'mahasiswa@uji.test', 'password' => 'tebakan'.$i])->status();
        }
        $this->assertSame(422, $kode[0]);
        $this->assertSame(429, end($kode));
    }

    public function test_keluar(): void
    {
        $this->kasus('BB-AK-32', 'Keluar', 'Partisi ekuivalen', 'Tekan Keluar, lalu buka halaman menu', 'Diminta masuk lagi');
        $this->post('/masuk', ['email' => 'mahasiswa@uji.test', 'password' => 'rahasia123']);
        $this->post('/keluar')->assertRedirect('/masuk');
        $this->app['auth']->forgetGuards();
        $this->get('/')->assertRedirect('/masuk');
    }

    public function test_alur_lupa_sandi(): void
    {
        $this->kasus('BB-AK-33', 'Lupa kata sandi', 'Transisi keadaan', 'Minta reset, admin mereset, masuk dengan sandi sementara, ganti sandi', 'Wajib ganti sandi dulu, lalu bisa memakai aplikasi');
        $this->post('/lupa-sandi', ['email' => 'mahasiswa@uji.test'])->assertRedirect('/masuk');
        $this->assertSame(1, PermintaanSandi::count());

        $r = $this->actingAs($this->admin)->post('/admin/pengguna/'.$this->mahasiswa->id.'/sandi');
        $sandi = session('sandi_baru')['sandi'];
        $r->assertRedirect();
        $this->post('/keluar');
        $this->app['auth']->forgetGuards();

        $this->post('/masuk', ['email' => 'mahasiswa@uji.test', 'password' => $sandi]);
        $this->get('/')->assertRedirect('/sandi');
        $this->post('/sandi', ['sandi_lama' => $sandi, 'password' => 'sandibaru1', 'password_confirmation' => 'sandibaru1'])->assertRedirect('/');
        $this->get('/')->assertOk();
    }

    public function test_lupa_sandi_tidak_membocorkan_email(): void
    {
        $this->kasus('BB-AK-34', 'Lupa kata sandi', 'Tebakan galat', 'Email terdaftar dan tidak terdaftar', 'Jawaban sama persis');
        $a = $this->postJson('/api/lupa-sandi', ['email' => 'mahasiswa@uji.test']);
        $b = $this->postJson('/api/lupa-sandi', ['email' => 'tidakada@uji.test']);
        $this->assertSame($a->json(), $b->json());
    }

    public static function dataGantiSandi(): array
    {
        return [
            ['BB-AK-40', 'Sandi lama salah', 'Ditolak', 'salah', 'sandibaru1', 'sandibaru1', false],
            ['BB-AK-41', 'Sandi baru sama dengan yang lama', 'Ditolak', 'rahasia123', 'rahasia123', 'rahasia123', false],
            ['BB-AK-42', 'Sandi baru 7 karakter', 'Ditolak', 'rahasia123', 'abcdefg', 'abcdefg', false],
            ['BB-AK-43', 'Semua benar', 'Sandi diganti', 'rahasia123', 'sandibaru1', 'sandibaru1', true],
        ];
    }

    #[DataProvider('dataGantiSandi')]
    public function test_ganti_sandi(string $id, string $masukan, string $harapan, string $lama, string $baru, string $ulang, bool $boleh): void
    {
        $this->kasus($id, 'Ganti kata sandi', 'Partisi ekuivalen', $masukan, $harapan);
        $r = $this->actingAs($this->mahasiswa)->post('/sandi', ['sandi_lama' => $lama, 'password' => $baru, 'password_confirmation' => $ulang]);
        $boleh ? $r->assertSessionHasNoErrors() : $r->assertSessionHasErrors();
    }
}
