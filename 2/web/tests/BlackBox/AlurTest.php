<?php

namespace Tests\BlackBox;

use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Ulasan;
use Tests\TestCase;

/** Alur utuh dari awal sampai akhir, lewat web dan lewat API untuk Flutter. */
class AlurTest extends TestCase
{
    public function test_web_dari_pesan_sampai_dinilai(): void
    {
        $this->kasus('BB-AL-01', 'Alur web', 'Skenario', 'Pilih menu, pesan QRIS, kirim bukti, penjual memproses, ambil, beri nilai, penjual membalas', 'Setiap tahap berhasil dan tampil ke kedua pihak');
        $m = $this->menu(['harga' => 15000, 'stok' => 5]);
        $this->actingAs($this->mahasiswa)->postJson('/keranjang', ['kunci' => (string) $m->id, 'jumlah' => 2])->assertJson(['semua' => 2, 'jumlahKios' => 2, 'totalKios' => 'Rp30.000']);
        $this->get('/')->assertSee('Lihat keranjang');
        $this->get('/keranjang')->assertSee('Rp30.000');
        $this->post('/pesan/'.$this->kios->id, ['metode' => 'qris', 'catatan' => 'pedas']);
        $p = Pesanan::first();
        $this->get('/pesanan/'.$p->id)->assertOk()->assertSee('A-001');
        $tanda = $this->getJson("/pesanan/$p->id/cek")->assertOk()->json('tanda');
        $this->post("/pesanan/$p->id/bukti", ['bukti' => $this->gambar()])->assertSessionHasNoErrors();
        $this->assertNotSame($tanda, $this->getJson("/pesanan/$p->id/cek")->json('tanda'));

        $this->actingAs($this->penjual)->get('/penjual/pesanan')->assertSee('A-001')->assertSee('pedas');
        $this->get("/pesanan/$p->id/bukti")->assertOk();
        foreach (['terima_bayar', 'masak', 'siap', 'selesai'] as $aksi) {
            $this->getJson('/penjual/pesanan/cek')->assertOk();
            $this->post('/penjual/pesanan/'.$p->id, ['aksi' => $aksi])->assertSessionHasNoErrors();
        }
        $this->get('/penjual/pesanan?tampil=riwayat')->assertSee('A-001');

        $this->actingAs($this->mahasiswa)->post("/pesanan/$p->id/ulas", ['bintang' => 4, 'komentar' => 'Enak'])->assertSessionHasNoErrors();
        $this->get("/pesanan/$p->id/struk")->assertOk()->assertSee('Rp30.000');
        $this->actingAs($this->penjual)->post('/penjual/ulasan/'.Ulasan::first()->id, ['balasan' => 'Terima kasih'])->assertSessionHasNoErrors();
        $this->actingAs($this->mahasiswa)->get('/ulasan/'.$this->kios->id)->assertSee('Enak')->assertSee('Terima kasih');
        $this->assertSame(3, $m->fresh()->stok);
    }

    public function test_web_batal_dan_uang_kembali(): void
    {
        $this->kasus('BB-AL-02', 'Alur web', 'Skenario', 'Pembeli membatalkan pesanan tunai; penjual membatalkan pesanan lunas lalu mengembalikan uang', 'Kedua pesanan batal, uang tercatat dikembalikan');
        $a = $this->pesanan([], $this->mahasiswa);
        $b = $this->pesanan(['status_bayar' => 'lunas'], $this->mahasiswa, null, 1, 'qris');
        $this->actingAs($this->mahasiswa)->post("/pesanan/$a->id/batal")->assertSessionHas('info', 'Pesanan dibatalkan.');
        $this->actingAs($this->penjual)->post('/penjual/pesanan/'.$b->id, ['aksi' => 'batal', 'alasan' => 'Bahan habis']);
        $this->get('/penjual/pesanan?tampil=pengembalian')->assertSee('A-002');
        $this->post("/penjual/pesanan/$b->id/kembalikan", ['cara' => 'transfer', 'catatan' => 'BSI'])->assertSessionHasNoErrors();
        $this->actingAs($this->mahasiswa)->get('/pesanan/'.$b->id)->assertSee('sudah dikembalikan lewat transfer')->assertSee('Bahan habis');
    }

    public function test_web_kelola_menu_dan_pilihan(): void
    {
        $this->kasus('BB-AL-03', 'Alur web', 'Skenario', 'Penjual membuat menu, menambah level dan pilihan, menandai habis, mengubah stok, lalu menghapus semuanya', 'Setiap langkah tersimpan');
        $this->actingAs($this->penjual)->post('/penjual/menu', ['nama' => 'Soto', 'kategori' => 'makanan', 'harga' => 12000, 'foto' => $this->gambar()])->assertSessionHasNoErrors();
        $m = Menu::first();
        $this->hapusNanti($m->foto);
        $this->assertFileExists(public_path($m->foto));
        $this->get('/penjual/menu/'.$m->id)->assertOk()->assertSee('Soto');
        $this->post('/penjual/menu/'.$m->id, ['nama' => 'Soto ayam', 'kategori' => 'makanan', 'harga' => 13000])->assertSessionHasNoErrors();
        $this->post("/penjual/menu/$m->id/grup", ['nama_grup' => 'Level', 'jenis' => 'satu'])->assertSessionHasNoErrors();
        $g = $m->grup()->first();
        $this->post("/penjual/grup/$g->id/pilihan", ['nama_pilihan' => 'Pedas', 'harga_pilihan' => 1000])->assertSessionHasNoErrors();
        $p = $g->pilihan()->first();
        $this->post("/penjual/pilihan/$p->id/tersedia");
        $this->assertFalse($p->fresh()->tersedia);
        $this->delete('/penjual/pilihan/'.$p->id);
        $this->delete('/penjual/grup/'.$g->id);
        $this->assertSame(0, $m->grup()->count());
        $this->post("/penjual/menu/$m->id/stok", ['stok' => 3]);
        $this->assertSame(3, $m->fresh()->stok);
        $this->get('/penjual')->assertSee('Stok menipis')->assertSee('Soto ayam');
        $this->post("/penjual/menu/$m->id/stok", ['stok' => '']);
        $this->assertNull($m->fresh()->stok);
        $this->post("/penjual/menu/$m->id/tersedia");
        $this->assertFalse($m->fresh()->tersedia);
        $this->delete('/penjual/menu/'.$m->id)->assertRedirect('/penjual/menu');
        $this->assertSame(0, Menu::count());
        $this->assertFileDoesNotExist(public_path($m->foto));
    }

    public function test_web_pengaturan_kantin(): void
    {
        $this->kasus('BB-AL-04', 'Alur web', 'Skenario', 'Penjual mengganti nama dan gambar QRIS, menutup lalu membuka kantin, menghentikan promo', 'Semua tersimpan; saat tutup mahasiswa tidak bisa menambah menu');
        $m = $this->menu();
        $promo = $this->promo();
        $this->actingAs($this->penjual)->post('/penjual/kantin', ['nama' => 'Kantin Baru', 'menit_masak' => 12, 'qris' => $this->gambar(20, 'q.png')])->assertSessionHasNoErrors();
        $this->hapusNanti($this->kios->fresh()->qris);
        $this->assertStringStartsWith('uploads/qris/', $this->kios->fresh()->qris);
        $this->post("/penjual/promo/$promo->id/aktif");
        $this->assertFalse($promo->fresh()->aktif);
        $this->get('/penjual/promo')->assertSee('UJI');
        $this->post('/penjual/kantin/buka');
        $this->actingAs($this->mahasiswa)->post('/keranjang', ['kunci' => (string) $m->id, 'jumlah' => 1])->assertSessionHasErrors('menu');
        $this->get('/')->assertSee('Tutup sementara');
        $this->actingAs($this->penjual)->post('/penjual/kantin/buka');
        $this->assertTrue($this->kios->fresh()->buka);
    }

    public function test_web_favorit_dan_pilih(): void
    {
        $this->kasus('BB-AL-05', 'Alur web', 'Skenario', 'Tekan hati, buka Favorit, buka halaman pilih level', 'Menu tampil di Favorit dan halaman pilih terbuka');
        $m = $this->menu(['nama' => 'Geprek'], ['Level' => ['satu', ['L1' => 0]]]);
        $this->actingAs($this->mahasiswa)->postJson('/favorit/'.$m->id)->assertJson(['favorit' => true]);
        $this->get('/favorit')->assertSee('Geprek');
        $this->get('/pilih/'.$m->id)->assertOk()->assertSee('L1');
        $this->post('/favorit/'.$m->id)->assertRedirect();
        $this->assertSame(0, $this->mahasiswa->favorit()->count());
        foreach (['/sandi'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_api_mahasiswa(): void
    {
        $this->kasus('BB-AL-06', 'Alur API Flutter', 'Skenario', 'Daftar, lihat menu, pesan, pantau, lihat riwayat, ulasan, ganti sandi, keluar', 'Semua menjawab JSON yang benar; token mati setelah keluar');
        $this->menu(['harga' => 30000], ['Level' => ['satu', ['L1' => 0]]]);
        $m = $this->menu(['harga' => 30000]);
        $this->promo();
        $r = $this->postJson('/api/daftar', ['nama' => 'Budi', 'nim' => '2321', 'email' => 'b@uji.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])->assertOk();
        $this->withToken($r->json('token'));
        $this->getJson('/api/saya')->assertJsonPath('user.nama', 'Budi');
        $k = $this->getJson('/api/kios')->assertOk()->json('kios.0');
        $this->assertSame(['Kantin Uji', 1, 2], [$k['nama'], count($k['promo']), count($k['menu'])]);
        $id = $this->postJson('/api/kios/'.$k['id'].'/pesan', ['metode' => 'tunai', 'item' => [['kunci' => (string) $m->id, 'jumlah' => 1]]])->json('pesanan.id');
        $this->getJson('/api/pesanan')->assertJsonCount(1, 'pesanan');
        $this->getJson('/api/pesanan/pantau')->assertJsonPath('pesanan.0.antrean', 'A-001');
        $this->getJson('/api/pesanan/'.$id)->assertJsonPath('pesanan.status', 'menunggu');
        $this->getJson('/api/kios/'.$k['id'].'/ulasan')->assertJsonCount(0, 'ulasan');
        $this->postJson('/api/sandi', ['sandi_lama' => 'rahasia123', 'password' => 'sandibaru1', 'password_confirmation' => 'sandibaru1'])->assertOk();
        $this->postJson('/api/keluar')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/saya')->assertUnauthorized();
    }

    public function test_api_penjual(): void
    {
        $this->kasus('BB-AL-07', 'Alur API Flutter', 'Skenario', 'Penjual membuka dasbor, antrean, menu, promo, ulasan, pengembalian; mengubah stok, foto, dan buka tutup', 'Semua menjawab JSON yang benar');
        $m = $this->menu(['stok' => 9]);
        $promo = $this->promo();
        $p = $this->pesanan(['status' => 'selesai'], $this->mahasiswa, $m);
        $this->pesanan([], $this->mahasiswa, $m);
        $u = Ulasan::create(['pesanan_id' => $p->id, 'user_id' => $p->user_id, 'kios_id' => $p->kios_id, 'bintang' => 5]);
        $this->token($this->penjual);
        $this->getJson('/api/penjual/beranda')->assertJson(['omzet' => 10000, 'menunggu' => 1, 'belum_dibalas' => 1]);
        $this->getJson('/api/penjual/antrean')->assertJsonCount(1, 'pesanan')->assertJsonPath('pesanan.0.pembeli', $this->mahasiswa->nama);
        $this->getJson('/api/penjual/menu')->assertJsonPath('menu.0.foto_asli', false);
        $this->postJson("/api/penjual/menu/$m->id/stok", ['stok' => 2])->assertJsonPath('menu.stok', 2);
        $this->postJson("/api/penjual/menu/$m->id/tersedia", ['tersedia' => false])->assertJsonPath('menu.tersedia', false);
        $this->post("/api/penjual/menu/$m->id/foto", ['foto' => $this->gambar()], ['Accept' => 'application/json'])->assertJsonPath('menu.foto_asli', true);
        $this->hapusNanti($m->fresh()->foto);
        $this->getJson('/api/penjual/promo')->assertJsonPath('promo.0.terpakai', 0);
        $this->postJson('/api/penjual/promo/'.$promo->id, ['aktif' => false])->assertJsonPath('promo.aktif', false);
        $this->getJson('/api/penjual/ulasan')->assertJsonCount(1, 'ulasan');
        $this->postJson('/api/penjual/ulasan/'.$u->id, ['balasan' => 'Siap'])->assertJsonPath('ulasan.balasan', 'Siap');
        $this->getJson('/api/penjual/pengembalian')->assertJsonCount(0, 'pesanan');
        $this->postJson('/api/penjual/buka', ['buka' => false])->assertJsonPath('kios.buka', false);
    }

    public function test_notifikasi_batal(): void
    {
        $this->kasus('BB-AL-08', 'Alur API Flutter', 'Nilai batas', 'Pesanan dibatalkan penjual; HP memeriksa 9 menit dan 11 menit kemudian', 'Terlihat pada menit ke-9, tidak lagi pada menit ke-11');
        $p = $this->pesanan([], $this->mahasiswa);
        $this->token($this->penjual)->postJson('/api/penjual/pesanan/'.$p->id, ['aksi' => 'batal']);
        $this->token($this->mahasiswa);
        $this->travel(9)->minutes();
        $this->getJson('/api/pesanan/pantau')->assertJsonPath('pesanan.0.status', 'batal');
        $this->travel(2)->minutes();
        $this->getJson('/api/pesanan/pantau')->assertJsonCount(0, 'pesanan');
    }

    public function test_halaman_tanpa_masuk(): void
    {
        $this->kasus('BB-AL-09', 'Alur web', 'Partisi ekuivalen', 'Tamu membuka halaman masuk, daftar, dan lupa sandi', 'Ketiganya terbuka');
        foreach (['/masuk', '/daftar', '/lupa-sandi'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
