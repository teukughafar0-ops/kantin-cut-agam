<?php

namespace Tests;

use App\Models\Kios;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Promo;
use App\Models\User;
use App\Support\LayananPesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as Dasar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

abstract class TestCase extends Dasar
{
    use RefreshDatabase;

    public $mockConsoleOutput = false;

    private static int $urut = 0;

    private static bool $siap = false;

    private ?array $kasus = null;

    protected Kios $kios;

    protected User $penjual;

    protected User $mahasiswa;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Storage::fake('local');
        // Rabu pukul 10.00, supaya hasil uji tidak bergantung pada jam komputer.
        $this->travelTo('2027-01-06 10:00:00');

        $this->admin = $this->akun('admin', ['email' => 'admin@uji.test']);
        $this->penjual = $this->akun('penjual', ['email' => 'penjual@uji.test']);
        $this->mahasiswa = $this->akun('mahasiswa', ['email' => 'mahasiswa@uji.test']);
        $this->kios = $this->penjual->kios()->create(['nama' => 'Kantin Uji', 'kode' => 'A', 'warna' => 'hijau', 'qris' => 'img/contoh-qris.png', 'buka' => true, 'menit_masak' => 10])->refresh();
    }

    /** Pengaman: uji menghapus isi database, jadi hanya boleh memakai database khusus uji. */
    protected function beforeRefreshingDatabase()
    {
        $k = config('database.connections.mysql');
        if (config('database.default') !== 'mysql' || $k['database'] !== 'kantin_uji') {
            throw new \RuntimeException('Uji dihentikan: database harus bernama kantin_uji, karena isinya dihapus.');
        }
        if (! self::$siap) {
            (new \PDO("mysql:host={$k['host']};port={$k['port']}", $k['username'], $k['password']))->exec("CREATE DATABASE IF NOT EXISTS `{$k['database']}`");
            self::$siap = true;
        }
    }

    protected function tearDown(): void
    {
        $catatan = getenv('CATATAN_UJI');
        if ($catatan && $this->kasus) {
            $s = $this->status();
            file_put_contents($catatan, json_encode($this->kasus + ['lulus' => ! $s->isFailure() && ! $s->isError(), 'pesan' => Str::limit(strtok($s->message(), "\n") ?: '', 200), 'uji' => class_basename($this).'::'.$this->nameWithDataSet()], JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND);
        }
        foreach (['menu', 'qris'] as $folder) {
            foreach ($this->unggahan[$folder] ?? [] as $berkas) {
                File::delete($berkas);
            }
        }
        parent::tearDown();
    }

    private array $unggahan = [];

    protected function hapusNanti(?string $lokasi): void
    {
        if ($lokasi && str_starts_with($lokasi, 'uploads/')) {
            $this->unggahan[explode('/', $lokasi)[1]][] = public_path($lokasi);
        }
    }

    /** Catat kasus uji untuk laporan. */
    protected function kasus(string $id, string $bagian, string $teknik, string $masukan, string $harapan): void
    {
        $this->kasus = compact('id', 'bagian', 'teknik', 'masukan', 'harapan');
    }

    protected function akun(string $peran = 'mahasiswa', array $isi = []): User
    {
        $n = ++self::$urut;

        return User::create($isi + ['nama' => 'Akun '.$n, 'nim' => $peran === 'mahasiswa' ? 'N'.$n : null, 'email' => 'akun'.$n.'@uji.test', 'password' => 'rahasia123', 'peran' => $peran])->refresh();
    }

    protected function menu(array $isi = [], array $grup = []): Menu
    {
        $m = $this->kios->menu()->create($isi + ['nama' => 'Nasi uji', 'kategori' => 'makanan', 'harga' => 10000]);
        foreach ($grup as $nama => [$jenis, $pilihan]) {
            $g = $m->grup()->create(['nama' => $nama, 'jenis' => $jenis]);
            foreach ($pilihan as $p => $harga) {
                $g->pilihan()->create(['nama' => $p, 'harga' => $harga]);
            }
        }

        return $m->refresh()->load('grup.pilihan');
    }

    protected function promo(array $isi = []): Promo
    {
        return $this->kios->promo()->create($isi + ['kode' => 'UJI', 'jenis' => 'nominal', 'nilai' => 5000, 'minimal' => 20000, 'mulai' => today(), 'sampai' => today()->addWeek()])->refresh();
    }

    /** Pesanan baru lewat aturan asli, lalu status diubah langsung kalau diminta. */
    protected function pesanan(array $ubah = [], ?User $pembeli = null, ?Menu $menu = null, int $jumlah = 1, string $metode = 'tunai'): Pesanan
    {
        $menu ??= $this->kios->menu()->first() ?? $this->menu();
        $p = LayananPesanan::buat($pembeli ?? $this->akun(), $this->kios->fresh(), [(string) $menu->id => $jumlah], $metode, null);
        if ($ubah) {
            Pesanan::withoutTimestamps(fn () => $p->forceFill($ubah)->save());
        }

        return $p->fresh();
    }

    protected function gambar(int $kb = 20, string $nama = 'foto.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($nama, 60, 60)->size($kb);
    }

    /** Ganti pengguna dengan sesi baru, seperti memakai HP yang berbeda. */
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->flushSession();
        $this->withoutToken();

        return parent::actingAs($user, 'web');
    }

    /** Berkas yang isinya tidak sesuai namanya. Jenisnya dibaca dari isi, sama seperti unggahan asli. */
    protected function palsu(string $nama, string $isi): UploadedFile
    {
        $lokasi = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($lokasi, $isi);

        return new UploadedFile($lokasi, $nama, 'image/jpeg', null, true);
    }

    protected function token(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('uji')->plainTextToken);
    }
}
