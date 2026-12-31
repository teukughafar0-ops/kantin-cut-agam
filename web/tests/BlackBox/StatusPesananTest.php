<?php

namespace Tests\BlackBox;

use App\Support\LayananPesanan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Uji transisi keadaan: 10 keadaan pesanan dikali 7 aksi penjual. */
class StatusPesananTest extends TestCase
{
    private const KEADAAN = [
        'Menunggu, tunai' => ['tunai', []],
        'Menunggu, QRIS belum bayar' => ['qris', []],
        'Menunggu, QRIS diperiksa' => ['qris', ['status_bayar' => 'diperiksa']],
        'Menunggu, QRIS lunas' => ['qris', ['status_bayar' => 'lunas']],
        'Disiapkan' => ['tunai', ['status' => 'diproses']],
        'Siap, tunai, 29 menit' => ['tunai', ['status' => 'siap', 'siap_pada' => '2027-01-06 09:31:00']],
        'Siap, tunai, 30 menit' => ['tunai', ['status' => 'siap', 'siap_pada' => '2027-01-06 09:30:00']],
        'Siap, QRIS lunas, 60 menit' => ['qris', ['status' => 'siap', 'status_bayar' => 'lunas', 'siap_pada' => '2027-01-06 09:00:00']],
        'Selesai' => ['tunai', ['status' => 'selesai', 'status_bayar' => 'lunas']],
        'Dibatalkan' => ['tunai', ['status' => 'batal']],
    ];

    /** Aksi yang sah dari tiap keadaan dan status sesudahnya. Selain ini harus ditolak. */
    private const SAH = [
        'Menunggu, tunai' => ['masak' => 'diproses', 'batal' => 'batal'],
        'Menunggu, QRIS belum bayar' => ['batal' => 'batal'],
        'Menunggu, QRIS diperiksa' => ['terima_bayar' => 'menunggu', 'tolak_bayar' => 'menunggu', 'batal' => 'batal'],
        'Menunggu, QRIS lunas' => ['masak' => 'diproses', 'batal' => 'batal'],
        'Disiapkan' => ['siap' => 'siap'],
        'Siap, tunai, 29 menit' => ['selesai' => 'selesai'],
        'Siap, tunai, 30 menit' => ['selesai' => 'selesai', 'tidak_diambil' => 'batal'],
        'Siap, QRIS lunas, 60 menit' => ['selesai' => 'selesai'],
        'Selesai' => [], 'Dibatalkan' => [],
    ];

    public static function dataTransisi(): array
    {
        $hasil = [];
        $n = 0;
        foreach (self::KEADAAN as $nama => [$metode, $ubah]) {
            foreach (LayananPesanan::AKSI as $aksi) {
                $hasil[] = [sprintf('BB-ST-%02d', ++$n), $nama, $metode, $ubah, $aksi, self::SAH[$nama][$aksi] ?? null];
            }
        }

        return $hasil;
    }

    #[DataProvider('dataTransisi')]
    public function test_transisi(string $id, string $nama, string $metode, array $ubah, string $aksi, ?string $jadi): void
    {
        $this->kasus($id, 'Status pesanan', 'Transisi keadaan', $nama.' + aksi '.$aksi, $jadi ? 'Berubah menjadi '.$jadi : 'Ditolak, status tetap');
        $p = $this->pesanan($ubah, null, null, 1, $metode);
        $awal = $p->status;
        $r = $this->token($this->penjual)->postJson('/api/penjual/pesanan/'.$p->id, ['aksi' => $aksi]);
        $jadi ? $r->assertOk() : $r->assertStatus(422);
        $this->assertSame($jadi ?? $awal, $p->fresh()->status);
    }

    public static function dataBatalPembeli(): array
    {
        return [
            ['BB-ST-80', 'Menunggu, tunai', true], ['BB-ST-81', 'Menunggu, QRIS belum bayar', true], ['BB-ST-82', 'Menunggu, QRIS diperiksa', false],
            ['BB-ST-83', 'Menunggu, QRIS lunas', false], ['BB-ST-84', 'Disiapkan', false], ['BB-ST-85', 'Siap, tunai, 30 menit', false], ['BB-ST-86', 'Selesai', false], ['BB-ST-87', 'Dibatalkan', false],
        ];
    }

    #[DataProvider('dataBatalPembeli')]
    public function test_batal_oleh_pembeli(string $id, string $nama, bool $boleh): void
    {
        $this->kasus($id, 'Status pesanan', 'Transisi keadaan', $nama.' + pembeli membatalkan', $boleh ? 'Berubah menjadi batal' : 'Ditolak, status tetap');
        [$metode, $ubah] = self::KEADAAN[$nama];
        $p = $this->pesanan($ubah, $this->mahasiswa, null, 1, $metode);
        $r = $this->token($this->mahasiswa)->postJson("/api/pesanan/$p->id/batal");
        $boleh ? $r->assertOk() : $r->assertStatus(422);
        $this->assertSame($boleh ? 'batal' : $p->status, $p->fresh()->status);
    }

    public static function dataKembali(): array
    {
        return [
            ['BB-KU-01', 'Lunas dibatalkan, dikembalikan tunai', 'Tercatat selesai', 'lunas', 'tunai', 200],
            ['BB-KU-02', 'Lunas dibatalkan, dikembalikan transfer', 'Tercatat selesai', 'lunas', 'transfer', 200],
            ['BB-KU-03', 'Lunas dibatalkan, dicatat "uang tidak masuk"', 'Ditolak', 'lunas', 'tidak_masuk', 422],
            ['BB-KU-04', 'Belum pasti dibayar, dicatat "uang tidak masuk"', 'Tercatat selesai', 'diperiksa', 'tidak_masuk', 200],
            ['BB-KU-05', 'Tunai belum bayar, lalu dibatalkan', 'Tidak ada pengembalian', 'belum', 'tunai', 422],
        ];
    }

    #[DataProvider('dataKembali')]
    public function test_pengembalian_uang(string $id, string $masukan, string $harapan, string $bayar, string $cara, int $kode): void
    {
        $this->kasus($id, 'Pengembalian uang', 'Tabel keputusan', $masukan, $harapan);
        $p = $this->pesanan(['status_bayar' => $bayar], null, null, 1, 'qris');
        $this->token($this->penjual)->postJson('/api/penjual/pesanan/'.$p->id, ['aksi' => 'batal'])->assertOk();
        $this->postJson("/api/penjual/pesanan/$p->id/kembalikan", ['cara' => $cara])->assertStatus($kode);
    }

    public function test_jam_batal_tidak_berubah(): void
    {
        $this->kasus('BB-KU-06', 'Pengembalian uang', 'Tebakan galat', 'Dibatalkan pukul 10.00, uang dikembalikan pukul 13.00', 'Riwayat tetap menulis Dibatalkan 10.00');
        $p = $this->pesanan(['status_bayar' => 'lunas'], $this->mahasiswa, null, 1, 'qris');
        $this->token($this->penjual)->postJson('/api/penjual/pesanan/'.$p->id, ['aksi' => 'batal']);
        $this->travelTo('2027-01-06 13:00:00');
        $this->postJson("/api/penjual/pesanan/$p->id/kembalikan", ['cara' => 'tunai'])->assertOk();
        $this->assertSame(['nama' => 'Dibatalkan', 'jam' => '10.00'], collect($p->fresh()->linimasa())->last());
    }
}
