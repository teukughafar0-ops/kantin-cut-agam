<?php

namespace Tests\BlackBox;

use App\Models\Pesanan;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PemesananTest extends TestCase
{
    private function pesan(array $isi, array $ubah = [])
    {
        $item = [];
        foreach ($isi as $kunci => $n) {
            $item[] = ['kunci' => (string) $kunci, 'jumlah' => $n];
        }

        return $this->token($this->mahasiswa)->postJson('/api/kios/'.$this->kios->id.'/pesan', $ubah + ['metode' => 'tunai', 'item' => $item]);
    }

    public static function dataKeputusan(): array
    {
        // kantin buka, ada QRIS, metode => boleh
        return [
            ['BB-PS-01', 'Kantin buka, tunai', 'Pesanan dibuat', true, false, 'tunai', 201],
            ['BB-PS-02', 'Kantin buka, QRIS, gambar QRIS ada', 'Pesanan dibuat', true, true, 'qris', 201],
            ['BB-PS-03', 'Kantin buka, QRIS, gambar QRIS belum ada', 'Ditolak', true, false, 'qris', 422],
            ['BB-PS-04', 'Kantin tutup, tunai', 'Ditolak', false, true, 'tunai', 422],
            ['BB-PS-05', 'Kantin tutup, QRIS', 'Ditolak', false, true, 'qris', 422],
            ['BB-PS-06', 'Metode "kartu"', 'Ditolak', true, true, 'kartu', 422],
        ];
    }

    #[DataProvider('dataKeputusan')]
    public function test_syarat_memesan(string $id, string $masukan, string $harapan, bool $buka, bool $qris, string $metode, int $kode): void
    {
        $this->kasus($id, 'Memesan', 'Tabel keputusan', $masukan, $harapan);
        $m = $this->menu();
        $this->kios->update(['buka' => $buka, 'qris' => $qris ? 'img/contoh-qris.png' : null]);
        $this->pesan([$m->id => 1], ['metode' => $metode])->assertStatus($kode);
        $this->assertSame($kode === 201 ? 1 : 0, Pesanan::count());
    }

    public static function dataCatatan(): array
    {
        return [['BB-PS-07', 200, 201], ['BB-PS-08', 201, 422]];
    }

    #[DataProvider('dataCatatan')]
    public function test_panjang_catatan(string $id, int $panjang, int $kode): void
    {
        $this->kasus($id, 'Memesan', 'Nilai batas', 'Catatan '.$panjang.' huruf', $kode === 201 ? 'Diterima' : 'Ditolak');
        $this->pesan([$this->menu()->id => 1], ['catatan' => str_repeat('x', $panjang)])->assertStatus($kode);
    }

    public function test_harga_dari_hp_diabaikan(): void
    {
        $this->kasus('BB-PS-09', 'Memesan', 'Tebakan galat', 'HP mengirim harga=1 dan total=1', 'Total tetap dihitung server');
        $m = $this->menu(['harga' => 15000]);
        $this->token($this->mahasiswa)->postJson('/api/kios/'.$this->kios->id.'/pesan', ['metode' => 'tunai', 'total' => 1, 'item' => [['kunci' => (string) $m->id, 'jumlah' => 2, 'harga' => 1]]])
            ->assertCreated()->assertJsonPath('pesanan.total', 30000);
    }

    public function test_nomor_antrean(): void
    {
        $this->kasus('BB-PS-10', 'Nomor antrean', 'Nilai batas', 'Tiga pesanan hari ini, lalu satu pesanan besok', 'A-001, A-002, A-003, besok kembali A-001');
        $this->menu();
        foreach (['A-001', 'A-002', 'A-003'] as $harap) {
            $this->assertSame($harap, $this->pesanan()->antrean());
        }
        $this->travel(1)->days();
        $this->assertSame('A-001', $this->pesanan()->antrean());
    }

    public function test_kirim_dua_kali(): void
    {
        $this->kasus('BB-PS-11', 'Memesan', 'Tebakan galat', 'Tombol Kirim pesanan terkirim dua kali', 'Hanya satu pesanan');
        $m = $this->menu();
        $this->actingAs($this->mahasiswa)->post('/keranjang', ['kunci' => (string) $m->id, 'jumlah' => 1]);
        $this->post('/pesan/'.$this->kios->id, ['metode' => 'tunai']);
        $this->post('/pesan/'.$this->kios->id, ['metode' => 'tunai'])->assertSessionHasErrors();
        $this->assertSame(1, Pesanan::count());
    }

    public function test_stok_gabungan_antar_pilihan(): void
    {
        $this->kasus('BB-PS-12', 'Memesan', 'Nilai batas', 'Stok 3; pesan 2 Level 1 dan 2 Level 2 dari menu yang sama', 'Ditolak karena totalnya 4');
        $m = $this->menu(['stok' => 3], ['Level' => ['satu', ['L1' => 0, 'L2' => 0]]]);
        [$a, $b] = $m->grup[0]->pilihan->pluck('id')->all();
        $this->pesan(["$m->id:$a" => 2, "$m->id:$b" => 2])->assertStatus(422);
        $this->assertSame(3, $m->fresh()->stok);
    }

    public function test_batas_tunai(): void
    {
        $this->kasus('BB-PS-13', 'Memesan', 'Nilai batas', 'Pesanan tunai ke-1, ke-2, dan ke-3 yang belum diambil', 'Ke-1 dan ke-2 diterima, ke-3 ditolak');
        $m = $this->menu();
        $this->pesan([$m->id => 1])->assertCreated();
        $this->pesan([$m->id => 1])->assertCreated();
        $this->pesan([$m->id => 1])->assertStatus(422)->assertJsonValidationErrors('metode');
    }

    public function test_batas_qris_belum_dibayar(): void
    {
        $this->kasus('BB-PS-14', 'Memesan', 'Tebakan galat', 'Stok 5; satu mahasiswa membuat 5 pesanan QRIS tanpa membayar', 'Dibatasi, supaya stok tidak habis oleh pesanan yang tidak dibayar');
        $m = $this->menu(['stok' => 5]);
        $kode = [];
        for ($i = 0; $i < 5; $i++) {
            $kode[] = $this->pesan([$m->id => 1], ['metode' => 'qris'])->status();
        }
        $this->assertContains(422, $kode);
        $this->assertGreaterThan(0, $m->fresh()->stok);
    }

    public static function dataPromo(): array
    {
        return [
            ['BB-PR-01', 'Nilai batas', 'Belanja Rp19.999 dari minimal Rp20.000', 'Ditolak', 19999, [], null],
            ['BB-PR-02', 'Nilai batas', 'Belanja tepat Rp20.000', 'Potongan Rp5.000', 20000, [], 5000],
            ['BB-PR-03', 'Nilai batas', 'Belanja Rp20.001', 'Potongan Rp5.000', 20001, [], 5000],
            ['BB-PR-04', 'Nilai batas', 'Hari terakhir promo', 'Berlaku', 20000, ['mulai' => '2027-01-01', 'sampai' => '2027-01-06'], 5000],
            ['BB-PR-05', 'Nilai batas', 'Sehari setelah promo berakhir', 'Ditolak', 20000, ['mulai' => '2027-01-01', 'sampai' => '2027-01-05'], null],
            ['BB-PR-06', 'Nilai batas', 'Sehari sebelum promo mulai', 'Ditolak', 20000, ['mulai' => '2027-01-07', 'sampai' => '2027-01-09'], null],
            ['BB-PR-07', 'Partisi ekuivalen', 'Promo dihentikan penjual', 'Ditolak', 20000, ['aktif' => false], null],
            ['BB-PR-08', 'Partisi ekuivalen', 'Diskon 20%, belanja Rp30.000', 'Potongan Rp6.000', 30000, ['jenis' => 'persen', 'nilai' => 20, 'maks_diskon' => 8000], 6000],
            ['BB-PR-09', 'Nilai batas', 'Diskon 20% maksimal Rp8.000, belanja Rp50.000', 'Potongan Rp8.000', 50000, ['jenis' => 'persen', 'nilai' => 20, 'maks_diskon' => 8000], 8000],
        ];
    }

    #[DataProvider('dataPromo')]
    public function test_promo(string $id, string $teknik, string $masukan, string $harapan, int $belanja, array $promo, ?int $diskon): void
    {
        $this->kasus($id, 'Promo', $teknik, $masukan, $harapan);
        $m = $this->menu(['harga' => $belanja]);
        $r = $this->pesan([$m->id => 1], ['promo' => $this->promo($promo)->id]);
        $diskon === null ? $r->assertStatus(422)->assertJsonValidationErrors('promo') : $r->assertCreated()->assertJsonPath('pesanan.total', $belanja - $diskon);
    }

    public function test_promo_sekali_pakai(): void
    {
        $this->kasus('BB-PR-10', 'Promo', 'Transisi keadaan', 'Promo sekali pakai: pakai, pakai lagi, batalkan yang pertama, pakai lagi', 'Diterima, ditolak, lalu diterima');
        $m = $this->menu(['harga' => 30000]);
        $promo = $this->promo(['sekali' => true])->id;
        $id = $this->pesan([$m->id => 1], ['promo' => $promo])->assertCreated()->json('pesanan.id');
        $this->pesan([$m->id => 1], ['promo' => $promo])->assertStatus(422);
        $this->postJson("/api/pesanan/$id/batal")->assertOk();
        $this->pesan([$m->id => 1], ['promo' => $promo])->assertCreated();
    }

    public function test_promo_kuota(): void
    {
        $this->kasus('BB-PR-11', 'Promo', 'Nilai batas', 'Kuota 1, dipakai dua mahasiswa', 'Yang pertama diterima, yang kedua ditolak');
        $m = $this->menu(['harga' => 30000]);
        $promo = $this->promo(['kuota' => 1])->id;
        $this->pesan([$m->id => 1], ['promo' => $promo])->assertCreated();
        $this->mahasiswa = $this->akun();
        $this->app['auth']->forgetGuards();
        $this->pesan([$m->id => 1], ['promo' => $promo])->assertStatus(422);
    }

    public static function dataBukti(): array
    {
        return [
            ['BB-BY-01', 'Partisi ekuivalen', 'Gambar JPG', 'Diterima, menunggu diperiksa', 'jpg', 100, true],
            ['BB-BY-02', 'Nilai batas', 'Gambar 4096 KB', 'Diterima', 'jpg', 4096, true],
            ['BB-BY-03', 'Nilai batas', 'Gambar 4097 KB', 'Ditolak', 'jpg', 4097, false],
            ['BB-BY-04', 'Partisi ekuivalen', 'Berkas PDF', 'Ditolak', 'pdf', 100, false],
            ['BB-BY-05', 'Tebakan galat', 'Berkas PHP bernama bukti.jpg', 'Ditolak', 'palsu', 1, false],
        ];
    }

    #[DataProvider('dataBukti')]
    public function test_bukti_bayar(string $id, string $teknik, string $masukan, string $harapan, string $jenis, int $kb, bool $boleh): void
    {
        $this->kasus($id, 'Bukti bayar', $teknik, $masukan, $harapan);
        $p = $this->pesanan([], $this->mahasiswa, null, 1, 'qris');
        $f = match ($jenis) {
            'pdf' => UploadedFile::fake()->create('bukti.pdf', $kb, 'application/pdf'),
            'palsu' => $this->palsu('bukti.jpg', '<?php echo 1;'),
            default => $this->gambar($kb),
        };
        $r = $this->token($this->mahasiswa)->post("/api/pesanan/$p->id/bukti", ['bukti' => $f], ['Accept' => 'application/json']);
        $boleh ? $r->assertOk()->assertJsonPath('pesanan.status_bayar', 'diperiksa') : $r->assertStatus(422);
    }

    public function test_bukti_dipakai_ulang(): void
    {
        $this->kasus('BB-BY-06', 'Bukti bayar', 'Tebakan galat', 'Gambar bukti yang sama dikirim untuk dua pesanan', 'Yang kedua ditolak');
        $a = $this->pesanan([], $this->mahasiswa, null, 1, 'qris');
        $b = $this->pesanan([], $this->mahasiswa, null, 1, 'qris');
        $this->token($this->mahasiswa);
        $f = fn () => UploadedFile::fake()->createWithContent('b.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
        $this->post("/api/pesanan/$a->id/bukti", ['bukti' => $f()], ['Accept' => 'application/json'])->assertOk();
        $this->post("/api/pesanan/$b->id/bukti", ['bukti' => $f()], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public static function dataUlasan(): array
    {
        return [
            ['BB-UL-01', 'Bintang 0', 'Ditolak', 0, 0, 422], ['BB-UL-02', 'Bintang 1', 'Diterima', 1, 0, 200], ['BB-UL-03', 'Bintang 5', 'Diterima', 5, 0, 200], ['BB-UL-04', 'Bintang 6', 'Ditolak', 6, 0, 422],
            ['BB-UL-05', 'Komentar 300 huruf', 'Diterima', 4, 300, 200], ['BB-UL-06', 'Komentar 301 huruf', 'Ditolak', 4, 301, 422],
        ];
    }

    #[DataProvider('dataUlasan')]
    public function test_ulasan(string $id, string $masukan, string $harapan, int $bintang, int $panjang, int $kode): void
    {
        $this->kasus($id, 'Ulasan', 'Nilai batas', $masukan, $harapan);
        $p = $this->pesanan(['status' => 'selesai', 'status_bayar' => 'lunas'], $this->mahasiswa);
        $this->token($this->mahasiswa)->postJson("/api/pesanan/$p->id/ulas", ['bintang' => $bintang, 'komentar' => str_repeat('x', $panjang)])->assertStatus($kode);
    }

    public function test_ulasan_dua_kali_dan_sebelum_diambil(): void
    {
        $this->kasus('BB-UL-07', 'Ulasan', 'Transisi keadaan', 'Menilai sebelum diambil, setelah diambil, lalu menilai lagi', 'Ditolak, diterima, ditolak');
        $p = $this->pesanan(['status' => 'siap'], $this->mahasiswa);
        $this->token($this->mahasiswa)->postJson("/api/pesanan/$p->id/ulas", ['bintang' => 5])->assertStatus(422);
        $p->update(['status' => 'selesai']);
        $this->postJson("/api/pesanan/$p->id/ulas", ['bintang' => 5])->assertOk();
        $this->postJson("/api/pesanan/$p->id/ulas", ['bintang' => 1])->assertStatus(422);
    }

    public function test_pesan_lagi(): void
    {
        $this->kasus('BB-PS-15', 'Pesan lagi', 'Partisi ekuivalen', 'Pesanan lama berisi satu menu tersedia dan satu menu habis', 'Yang tersedia masuk keranjang, yang habis dilewati dengan pemberitahuan');
        $a = $this->menu(['nama' => 'Ada']);
        $b = $this->menu(['nama' => 'Habis']);
        $id = $this->pesan([$a->id => 2, $b->id => 1])->json('pesanan.id');
        $b->update(['tersedia' => false]);
        $this->actingAs($this->mahasiswa)->post("/pesanan/$id/ulang")->assertRedirect('/keranjang')->assertSessionHas('info', '1 menu dilewati karena habis atau sudah berubah.');
        $this->assertSame([$a->id => 2], session('keranjang'));
    }
}
