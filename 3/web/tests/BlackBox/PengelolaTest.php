<?php

namespace Tests\BlackBox;

use App\Models\Kios;
use App\Models\Menu;
use App\Models\Ulasan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PengelolaTest extends TestCase
{
    public static function dataMenu(): array
    {
        return [
            ['BB-MN-01', 'Partisi ekuivalen', 'Isian benar', 'Menu tersimpan', [], true],
            ['BB-MN-02', 'Nilai batas', 'Harga Rp499', 'Ditolak', ['harga' => 499], false],
            ['BB-MN-03', 'Nilai batas', 'Harga Rp500', 'Tersimpan', ['harga' => 500], true],
            ['BB-MN-04', 'Nilai batas', 'Harga Rp1.000.000', 'Tersimpan', ['harga' => 1000000], true],
            ['BB-MN-05', 'Nilai batas', 'Harga Rp1.000.001', 'Ditolak', ['harga' => 1000001], false],
            ['BB-MN-06', 'Nilai batas', 'Stok -1', 'Ditolak', ['stok' => -1], false],
            ['BB-MN-07', 'Nilai batas', 'Stok 0', 'Tersimpan', ['stok' => 0], true],
            ['BB-MN-08', 'Nilai batas', 'Stok 9999', 'Tersimpan', ['stok' => 9999], true],
            ['BB-MN-09', 'Nilai batas', 'Stok 10000', 'Ditolak', ['stok' => 10000], false],
            ['BB-MN-10', 'Partisi ekuivalen', 'Kategori "sarapan"', 'Ditolak', ['kategori' => 'sarapan'], false],
            ['BB-MN-11', 'Partisi ekuivalen', 'Nama kosong', 'Ditolak', ['nama' => ''], false],
            ['BB-MN-12', 'Partisi ekuivalen', 'Harga "15.000" dengan titik', 'Tersimpan 15000', ['harga' => '15.000'], true],
            ['BB-MN-13', 'Partisi ekuivalen', 'Harga "15.00" salah titik', 'Ditolak', ['harga' => '15.00'], false],
            ['BB-MN-14', 'Partisi ekuivalen', 'Harga "Rp 15.000"', 'Tersimpan 15000', ['harga' => 'Rp 15.000'], true],
        ];
    }

    #[DataProvider('dataMenu')]
    public function test_simpan_menu(string $id, string $teknik, string $masukan, string $harapan, array $ubah, bool $boleh): void
    {
        $this->kasus($id, 'Kelola menu', $teknik, $masukan, $harapan);
        $r = $this->actingAs($this->penjual)->post('/penjual/menu', $ubah + ['nama' => 'Soto', 'kategori' => 'makanan', 'harga' => 12000]);
        $boleh ? $r->assertSessionHasNoErrors() : $r->assertSessionHasErrors();
        $this->assertSame($boleh ? 1 : 0, Menu::count());
        if (str_contains($harapan, '15000')) {
            $this->assertSame(15000, Menu::first()->harga);
        }
    }

    public static function dataFoto(): array
    {
        return [['BB-MN-20', 'Foto 2048 KB', true, 2048], ['BB-MN-21', 'Foto 2049 KB', false, 2049], ['BB-MN-22', 'Berkas PHP bernama foto.jpg', false, 0]];
    }

    #[DataProvider('dataFoto')]
    public function test_foto(string $id, string $masukan, bool $boleh, int $kb): void
    {
        $this->kasus($id, 'Foto menu', $kb ? 'Nilai batas' : 'Tebakan galat', $masukan, $boleh ? 'Foto diganti' : 'Ditolak, foto lama tetap');
        $m = $this->menu(['foto' => 'img/menu/soto.jpg']);
        $f = $kb ? $this->gambar($kb) : $this->palsu('foto.jpg', '<?php echo 1;');
        $r = $this->actingAs($this->penjual)->post("/penjual/menu/$m->id/foto", ['foto' => $f]);
        $this->hapusNanti($baru = $m->fresh()->foto);
        $boleh ? $r->assertSessionHasNoErrors() : $r->assertSessionHasErrors('foto');
        $this->assertSame($boleh, $baru !== 'img/menu/soto.jpg');
    }

    public static function dataPromo(): array
    {
        return [
            ['BB-PO-01', 'Partisi ekuivalen', 'Isian benar', 'Promo dibuat', [], true],
            ['BB-PO-02', 'Nilai batas', 'Diskon 0%', 'Ditolak', ['nilai' => 0], false],
            ['BB-PO-03', 'Nilai batas', 'Diskon 1%', 'Dibuat', ['nilai' => 1], true],
            ['BB-PO-04', 'Nilai batas', 'Diskon 90%', 'Dibuat', ['nilai' => 90], true],
            ['BB-PO-05', 'Nilai batas', 'Diskon 91%', 'Ditolak', ['nilai' => 91], false],
            ['BB-PO-06', 'Nilai batas', 'Potongan Rp20.000, minimal belanja Rp20.000', 'Ditolak, total bisa nol', ['jenis' => 'nominal', 'nilai' => 20000], false],
            ['BB-PO-07', 'Nilai batas', 'Potongan Rp19.999, minimal belanja Rp20.000', 'Dibuat', ['jenis' => 'nominal', 'nilai' => 19999], true],
            ['BB-PO-13', 'Partisi ekuivalen', 'Potongan "5.000", minimal belanja "25.000"', 'Dibuat', ['jenis' => 'nominal', 'nilai' => '5.000', 'minimal' => '25.000'], true],
            ['BB-PO-08', 'Partisi ekuivalen', 'Selesai sebelum mulai', 'Ditolak', ['mulai' => '2027-01-10', 'sampai' => '2027-01-09'], false],
            ['BB-PO-09', 'Partisi ekuivalen', 'Kode sudah dipakai', 'Ditolak', ['kode' => 'lama'], false],
            ['BB-PO-10', 'Partisi ekuivalen', 'Kode berisi spasi', 'Ditolak', ['kode' => 'HEMAT 5'], false],
            ['BB-PO-11', 'Tebakan galat', 'Kode dikirim sebagai larik', 'Ditolak, tidak galat', ['kode' => ['x']], false],
            ['BB-PO-12', 'Partisi ekuivalen', 'Minimal belanja kosong', 'Ditolak', ['jenis' => 'nominal', 'minimal' => ''], false],
        ];
    }

    #[DataProvider('dataPromo')]
    public function test_buat_promo(string $id, string $teknik, string $masukan, string $harapan, array $ubah, bool $boleh): void
    {
        $this->kasus($id, 'Kelola promo', $teknik, $masukan, $harapan);
        $this->promo(['kode' => 'LAMA']);
        $r = $this->actingAs($this->penjual)->post('/penjual/promo', $ubah + ['kode' => 'baru5', 'jenis' => 'persen', 'nilai' => 10, 'minimal' => 20000, 'mulai' => '2027-01-06', 'sampai' => '2027-01-09']);
        $r->assertRedirect();
        $boleh ? $r->assertSessionHasNoErrors() : $r->assertSessionHasErrors();
        $this->assertSame($boleh ? 2 : 1, $this->kios->promo()->count());
    }

    public static function dataJadwal(): array
    {
        return [
            ['BB-JD-01', 'Senin 07.00 sampai 16.00', 'Tersimpan', ['1' => ['aktif' => 1, 'buka' => '07:00', 'tutup' => '16:00']], true],
            ['BB-JD-02', 'Tutup lebih awal dari buka', 'Ditolak', ['1' => ['aktif' => 1, 'buka' => '16:00', 'tutup' => '07:00']], false],
            ['BB-JD-03', 'Jam buka sama dengan jam tutup', 'Ditolak', ['1' => ['aktif' => 1, 'buka' => '07:00', 'tutup' => '07:00']], false],
            ['BB-JD-04', 'Hari dicentang tanpa jam', 'Ditolak', ['1' => ['aktif' => 1]], false],
            ['BB-JD-05', 'Tidak ada hari yang dicentang', 'Ditolak', [], false],
            ['BB-JD-06', 'Jam 25:00', 'Ditolak', ['1' => ['aktif' => 1, 'buka' => '07:00', 'tutup' => '25:00']], false],
        ];
    }

    #[DataProvider('dataJadwal')]
    public function test_jadwal(string $id, string $masukan, string $harapan, array $hari, bool $boleh): void
    {
        $this->kasus($id, 'Jam buka', 'Partisi ekuivalen', $masukan, $harapan);
        $r = $this->actingAs($this->penjual)->post('/penjual/kantin/jadwal', ['ikut_jadwal' => 1, 'hari' => $hari]);
        $boleh ? $r->assertSessionHasNoErrors() : $r->assertSessionHasErrors();
        $this->assertSame($boleh, $this->kios->fresh()->ikut_jadwal);
    }

    public static function dataMenit(): array
    {
        return [['BB-JD-10', 0, false], ['BB-JD-11', 1, true], ['BB-JD-12', 120, true], ['BB-JD-13', 121, false]];
    }

    #[DataProvider('dataMenit')]
    public function test_lama_masak(string $id, int $menit, bool $boleh): void
    {
        $this->kasus($id, 'Pengaturan kantin', 'Nilai batas', 'Lama masak '.$menit.' menit', $boleh ? 'Tersimpan' : 'Ditolak');
        $r = $this->actingAs($this->penjual)->post('/penjual/kantin', ['nama' => 'Kantin', 'menit_masak' => $menit]);
        $boleh ? $r->assertSessionHasNoErrors() : $r->assertSessionHasErrors('menit_masak');
    }

    public static function dataKantin(): array
    {
        return [
            ['BB-AD-01', 'Partisi ekuivalen', 'Kode "B"', 'Tersimpan', ['kode' => 'b'], false, true],
            ['BB-AD-02', 'Nilai batas', 'Kode 2 huruf', 'Tersimpan', ['kode' => 'KC'], false, true],
            ['BB-AD-03', 'Nilai batas', 'Kode 3 huruf', 'Ditolak', ['kode' => 'KCA'], false, false],
            ['BB-AD-04', 'Partisi ekuivalen', 'Kode angka', 'Ditolak', ['kode' => '1'], false, false],
            ['BB-AD-05', 'Tabel keputusan', 'Ganti kode saat ada pesanan berjalan', 'Ditolak', ['kode' => 'B'], true, false],
            ['BB-AD-06', 'Tebakan galat', 'Kode dikirim sebagai larik', 'Ditolak, tidak galat', ['kode' => ['x']], false, false],
        ];
    }

    #[DataProvider('dataKantin')]
    public function test_data_kantin(string $id, string $teknik, string $masukan, string $harapan, array $ubah, bool $adaPesanan, bool $boleh): void
    {
        $this->kasus($id, 'Data kantin (admin)', $teknik, $masukan, $harapan);
        if ($adaPesanan) {
            $this->pesanan();
        }
        $r = $this->actingAs($this->admin)->post('/admin/kantin', $ubah + ['nama_kios' => 'Kantin', 'kode' => 'A', 'nama' => 'Penjual', 'email' => 'penjual@uji.test']);
        $r->assertRedirect();
        $boleh ? $r->assertSessionHasNoErrors() : $r->assertSessionHasErrors('kode');
    }

    public function test_pasang_baru(): void
    {
        $this->kasus('BB-AD-07', 'Data kantin (admin)', 'Transisi keadaan', 'Pemasangan baru: belum ada kantin, admin mengisi data', 'Halaman menu tetap terbuka saat kosong, lalu kantin dan akun penjual dibuat');
        $this->penjual->delete();
        $this->actingAs($this->mahasiswa)->get('/')->assertOk()->assertSee('Kantin belum siap');
        $this->actingAs($this->admin)->get('/admin')->assertOk();
        $this->post('/admin/kantin', ['nama_kios' => 'Baru', 'kode' => 'A', 'nama' => 'Bu Cut', 'email' => 'cut@uji.test', 'password' => 'rahasia123'])->assertSessionHasNoErrors();
        $this->assertSame('cut@uji.test', Kios::utama()->pemilik->email);
    }

    public function test_sembunyikan_ulasan(): void
    {
        $this->kasus('BB-AD-08', 'Moderasi ulasan', 'Transisi keadaan', 'Admin menyembunyikan ulasan bintang 1 dari dua ulasan (5 dan 1)', 'Ulasan hilang dan nilai naik dari 3,0 menjadi 5,0');
        $u = [];
        foreach ([5, 1] as $b) {
            $p = $this->pesanan(['status' => 'selesai']);
            $u[] = Ulasan::create(['pesanan_id' => $p->id, 'user_id' => $p->user_id, 'kios_id' => $p->kios_id, 'bintang' => $b, 'komentar' => 'Nilai '.$b]);
        }
        $this->assertEquals(3, Kios::utama()->rating);
        $this->actingAs($this->admin)->post('/admin/ulasan/'.$u[1]->id)->assertRedirect();
        $this->assertEquals(5, Kios::utama()->rating);
        $this->actingAs($this->mahasiswa)->get('/ulasan/'.$this->kios->id)->assertDontSee('Nilai 1');
    }

    public static function dataTanggal(): array
    {
        return [
            ['BB-LP-01', 'Tanpa tanggal', '7 hari terakhir', '', 200, 7],
            ['BB-LP-02', 'Dari dan sampai di hari yang sama', '1 hari', '?dari=2027-01-06&sampai=2027-01-06', 200, 1],
            ['BB-LP-03', 'Sampai lebih awal dari Dari', 'Ditolak', '?dari=2027-01-06&sampai=2027-01-01', 422, null],
            ['BB-LP-04', 'Tanggal 2027-02-30', 'Ditolak', '?dari=2027-02-30', 422, null],
            ['BB-LP-05', 'Rentang 10 tahun', 'Dipotong menjadi 1 tahun', '?dari=2017-01-06&sampai=2027-01-06', 200, 366],
            ['BB-LP-06', 'Tanggal dikirim sebagai larik', 'Ditolak, tidak galat', '?dari[]=x', 422, null],
        ];
    }

    #[DataProvider('dataTanggal')]
    public function test_rentang_laporan(string $id, string $masukan, string $harapan, string $url, int $kode, ?int $hari): void
    {
        $this->kasus($id, 'Laporan', 'Nilai batas', $masukan, $harapan);
        $r = $this->token($this->penjual)->getJson('/api/penjual/laporan'.$url)->assertStatus($kode);
        if ($hari) {
            $this->assertCount($hari, $r->json('harian'));
        }
    }

    public function test_isi_laporan(): void
    {
        $this->kasus('BB-LP-07', 'Laporan', 'Partisi ekuivalen', 'Selesai tunai 10.000, selesai QRIS 20.000, batal 10.000, masih menunggu 10.000', 'Penjualan 30.000 dari 2 pesanan; tunai 10.000, QRIS 20.000');
        $m = $this->menu();
        $this->pesanan(['status' => 'selesai'], null, $m);
        $this->pesanan(['status' => 'selesai', 'status_bayar' => 'lunas'], null, $m, 2, 'qris');
        $this->pesanan(['status' => 'batal'], null, $m);
        $this->pesanan([], null, $m);
        $this->token($this->penjual)->getJson('/api/penjual/laporan')->assertJson(['omzet' => 30000, 'pesanan' => 2, 'tunai' => 10000, 'qris' => 20000]);
    }

    public function test_unduh_csv(): void
    {
        $this->kasus('BB-LP-08', 'Laporan', 'Tebakan galat', 'Nama pembeli =HYPERLINK("http://x") diunduh ke CSV', 'Ditulis sebagai teks, tidak dijalankan Excel');
        $this->pesanan(['status' => 'selesai'], $this->akun('mahasiswa', ['nama' => '=HYPERLINK("http://x")']));
        $isi = $this->actingAs($this->penjual)->get('/penjual/laporan/unduh')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $isi);
        $this->assertStringContainsString('A-001', $isi);
    }
}
