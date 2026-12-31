<?php

namespace Tests\WhiteBox;

use App\Models\Pesanan;
use App\Support\Keranjang;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Uji jalur dasar (basis path): satu kasus untuk tiap jalur mandiri di dalam fungsi. */
class ModelTest extends TestCase
{
    public static function jalurJadwal(): array
    {
        // 2027-01-06 adalah hari Rabu (3)
        $rabu = ['hari' => 3, 'buka' => '07:00', 'tutup' => '16:00'];

        return [
            ['WB-JB-01', 'Sakelar mati', '10:00', false, false, [], false, 'Tutup sementara'],
            ['WB-JB-02', 'Sakelar nyala, tanpa jadwal', '10:00', true, false, [], true, 'Buka'],
            ['WB-JB-03', 'Jadwal hari ini, di dalam jam', '10:00', true, true, [$rabu], true, 'Buka sampai 16.00'],
            ['WB-JB-04', 'Tepat pada jam buka', '07:00', true, true, [$rabu], true, 'Buka sampai 16.00'],
            ['WB-JB-05', 'Satu detik sebelum tutup', '15:59:59', true, true, [$rabu], true, 'Buka sampai 16.00'],
            ['WB-JB-06', 'Tepat pada jam tutup', '16:00', true, true, [$rabu], false, 'Buka hari Rabu pukul 07.00'],
            ['WB-JB-07', 'Sebelum jam buka', '06:00', true, true, [$rabu], false, 'Buka hari ini pukul 07.00'],
            ['WB-JB-08', 'Buka lagi besok', '17:00', true, true, [$rabu, ['hari' => 4] + $rabu], false, 'Buka besok pukul 07.00'],
            ['WB-JB-09', 'Buka lagi hari lain', '17:00', true, true, [['hari' => 1] + $rabu], false, 'Buka hari Senin pukul 07.00'],
            ['WB-JB-10', 'Ikut jadwal tetapi jadwal kosong', '10:00', true, true, [], false, 'Tutup'],
        ];
    }

    #[DataProvider('jalurJadwal')]
    public function test_jadwal(string $id, string $masukan, string $jam, bool $buka, bool $ikut, array $jadwal, bool $harap, string $teks): void
    {
        $this->kasus($id, 'Kios::sedangBuka, keteranganBuka', 'Jalur dasar', $masukan, ($harap ? 'Buka' : 'Tutup').': "'.$teks.'"');
        $this->travelTo('2027-01-06 '.$jam);
        $this->kios->update(['buka' => $buka, 'ikut_jadwal' => $ikut]);
        $this->kios->jadwal()->createMany($jadwal);
        $k = $this->kios->fresh();
        $this->assertSame($harap, $k->sedangBuka());
        $this->assertSame($teks, $k->keteranganBuka());
    }

    public static function jalurPromo(): array
    {
        return [
            ['WB-PM-01', 'Subtotal di bawah minimal', ['minimal' => 20000], 19999, 0],
            ['WB-PM-02', 'Nominal', ['nilai' => 5000], 20000, 5000],
            ['WB-PM-03', 'Persen tanpa batas', ['jenis' => 'persen', 'nilai' => 15], 20001, 3000],
            ['WB-PM-04', 'Persen kena batas potongan', ['jenis' => 'persen', 'nilai' => 50, 'maks_diskon' => 8000], 20000, 8000],
            ['WB-PM-05', 'Potongan lebih besar dari subtotal', ['nilai' => 50000, 'minimal' => 1000], 20000, 20000],
        ];
    }

    #[DataProvider('jalurPromo')]
    public function test_hitung_promo(string $id, string $masukan, array $isi, int $subtotal, int $harap): void
    {
        $this->kasus($id, 'Promo::hitung', 'Jalur dasar', $masukan, 'Potongan Rp'.number_format($harap, 0, ',', '.'));
        $this->assertSame($harap, $this->promo($isi)->hitung($subtotal));
    }

    public static function jalurMasalahPromo(): array
    {
        return [
            ['WB-PM-10', 'aktif = salah', ['aktif' => false], 'sudah tidak berlaku'],
            ['WB-PM-11', 'Hari ini < mulai', ['mulai' => '2027-01-07'], 'sudah tidak berlaku'],
            ['WB-PM-12', 'Hari ini > sampai', ['mulai' => '2027-01-01', 'sampai' => '2027-01-05'], 'sudah tidak berlaku'],
            ['WB-PM-13', 'Subtotal < minimal', ['minimal' => 50000], 'lagi untuk memakai'],
            ['WB-PM-14', 'Terpakai >= kuota', ['kuota' => 1], 'Kuota promo'],
            ['WB-PM-15', 'Sekali pakai dan sudah dipakai', ['sekali' => true], 'sudah pernah kamu pakai'],
            ['WB-PM-16', 'Semua syarat terpenuhi', [], null],
        ];
    }

    #[DataProvider('jalurMasalahPromo')]
    public function test_masalah_promo(string $id, string $masukan, array $isi, ?string $harap): void
    {
        $this->kasus($id, 'Promo::masalah', 'Jalur dasar', $masukan, $harap ? 'Pesan "'.$harap.'"' : 'null (boleh dipakai)');
        $promo = $this->promo($isi);
        $this->pesanan(['promo_id' => $promo->id], $this->mahasiswa);
        $hasil = $promo->masalah($this->mahasiswa, 20000);
        $harap ? $this->assertStringContainsString($harap, $hasil) : $this->assertNull($hasil);
    }

    public static function dataKunci(): array
    {
        return [
            ['WB-KJ-01', '12', 12, []], ['WB-KJ-02', '12:3', 12, [3]], ['WB-KJ-03', '12:3-7', 12, [3, 7]],
        ];
    }

    #[DataProvider('dataKunci')]
    public function test_kunci(string $id, string $kunci, int $menu, array $pilihan): void
    {
        $this->kasus($id, 'Keranjang::kunci, menuId, pilihanId', 'Jalur dasar', 'Kunci "'.$kunci.'"', 'Terurai lalu tersusun kembali sama persis');
        $this->assertSame($menu, Keranjang::menuId($kunci));
        $this->assertSame($pilihan, Keranjang::pilihanId($kunci));
        $this->assertSame($kunci, Keranjang::kunci($menu, array_reverse($pilihan)));
        $this->assertSame(1, preg_match(Keranjang::POLA_KUNCI, $kunci));
    }

    public static function jalurMasalahMenu(): array
    {
        return [
            ['WB-KJ-10', 'Menu tidak ada', 'hilang', null], ['WB-KJ-11', 'tersedia = salah', 'habis', 'sedang habis'], ['WB-KJ-12', 'jumlah > stok', 'stok', 'tinggal 1'],
            ['WB-KJ-13', 'Nomor pilihan tidak dikenal', 'asing', 'sudah berubah'], ['WB-KJ-14', 'Pilihan ditandai habis', 'pilihanhabis', 'sedang habis'],
            ['WB-KJ-15', 'Grup wajib belum dipilih', 'kosong', 'Pilih satu level'], ['WB-KJ-16', 'Semua syarat terpenuhi', 'benar', null],
        ];
    }

    #[DataProvider('jalurMasalahMenu')]
    public function test_masalah_menu(string $id, string $masukan, string $jalur, ?string $harap): void
    {
        $this->kasus($id, 'Keranjang::uraikan, masalah', 'Jalur dasar', $masukan, $jalur === 'hilang' ? 'Baris dilewati' : ($harap ? 'Pesan "'.$harap.'"' : 'null (boleh dipesan)'));
        $m = $this->menu([], ['Level' => ['satu', ['L1' => 0]]]);
        $p = $m->grup[0]->pilihan[0];
        $kunci = $m->id.':'.$p->id;
        match ($jalur) {
            'habis' => $m->tersedia = false, 'stok' => $m->stok = 1, 'pilihanhabis' => $p->tersedia = false,
            'asing' => $kunci = $m->id.':999999', 'kosong' => $kunci = (string) $m->id, 'hilang' => $kunci = '999999', default => null,
        };
        $hasil = Keranjang::uraikan([$kunci => 2], collect([$m]));
        if ($jalur === 'hilang') {
            $this->assertCount(0, $hasil);
        } elseif ($harap) {
            $this->assertStringContainsString($harap, $hasil[0]->masalah);
        } else {
            $this->assertNull($hasil[0]->masalah);
        }
    }

    public static function jalurPerkiraan(): array
    {
        return [
            ['WB-PG-01', 'diproses sejak 10.00, lama masak 10 menit', ['status' => 'diproses', 'diproses_pada' => '2027-01-06 10:00:00'], 'tunai', '10.10'],
            ['WB-PG-02', 'diproses, tetapi sudah lewat waktunya', ['status' => 'diproses', 'diproses_pada' => '2027-01-06 09:00:00'], 'tunai', '10.01'],
            ['WB-PG-03', 'menunggu, tunai, tanpa antrean di depan', [], 'tunai', '10.10'],
            ['WB-PG-04', 'menunggu, QRIS belum dibayar', [], 'qris', null],
            ['WB-PG-05', 'menunggu, QRIS sedang diperiksa', ['status_bayar' => 'diperiksa'], 'qris', '10.10'],
            ['WB-PG-06', 'selesai', ['status' => 'selesai'], 'tunai', null],
        ];
    }

    #[DataProvider('jalurPerkiraan')]
    public function test_perkiraan_siap(string $id, string $masukan, array $ubah, string $metode, ?string $harap): void
    {
        $this->kasus($id, 'Pesanan::perkiraanSiap', 'Jalur dasar', $masukan, $harap ?? 'null');
        $this->assertSame($harap, $this->pesanan($ubah, null, null, 1, $metode)->perkiraanSiap()?->format('H.i'));
    }

    public function test_antrean_di_depan(): void
    {
        $this->kasus('WB-PG-07', 'Pesanan::antreanDiDepan', 'Jalur dasar', 'Nomor 1 selesai, 2 menunggu, 3 disiapkan, 4 menunggu; dilihat dari nomor 4 dan nomor 1', '2 di depan nomor 4, 0 untuk yang selesai');
        $a = $this->pesanan(['status' => 'selesai']);
        $this->pesanan();
        $this->pesanan(['status' => 'diproses']);
        $this->assertSame(2, $this->pesanan()->antreanDiDepan());
        $this->assertSame(0, $a->antreanDiDepan());
    }

    public static function jalurLabelUang(): array
    {
        $s = ['pengembalian' => 'selesai', 'dikembalikan_pada' => '2027-01-06 13:00:00'];

        return [
            ['WB-PG-10', 'pengembalian = null', [], null],
            ['WB-PG-11', 'perlu, lunas', ['pengembalian' => 'perlu', 'status_bayar' => 'lunas'], 'akan dikembalikan'],
            ['WB-PG-12', 'perlu, belum pasti lunas', ['pengembalian' => 'perlu', 'status_bayar' => 'diperiksa'], 'sedang diperiksa'],
            ['WB-PG-13', 'selesai, uang tidak masuk', $s + ['cara_pengembalian' => 'tidak_masuk'], 'tidak ada uang'],
            ['WB-PG-14', 'selesai, tunai', $s + ['cara_pengembalian' => 'tunai'], 'dikembalikan tunai'],
            ['WB-PG-15', 'selesai, transfer', $s + ['cara_pengembalian' => 'transfer'], 'lewat transfer'],
        ];
    }

    #[DataProvider('jalurLabelUang')]
    public function test_label_pengembalian(string $id, string $masukan, array $ubah, ?string $harap): void
    {
        $this->kasus($id, 'Pesanan::labelPengembalian', 'Jalur dasar', $masukan, $harap ? 'Memuat "'.$harap.'"' : 'null');
        $hasil = $this->pesanan($ubah, null, null, 1, 'qris')->labelPengembalian();
        $harap ? $this->assertStringContainsString($harap, $hasil) : $this->assertNull($hasil);
    }

    public function test_estimasi(): void
    {
        $this->kasus('WB-PG-16', 'Kios::estimasi', 'Jalur dasar', 'Lama masak 10, antrean 0 dan 3', '10 menit dan 16 menit');
        $this->assertSame(10, $this->kios->estimasi(0));
        $this->assertSame(16, $this->kios->estimasi(3));
    }

    public function test_label_bayar(): void
    {
        $this->kasus('WB-PG-17', 'Pesanan::labelBayar', 'Cakupan cabang', 'Tunai belum, QRIS diperiksa, QRIS lunas', 'Tiga label yang sesuai');
        $f = fn ($m, $s) => (new Pesanan(['metode' => $m, 'status_bayar' => $s]))->labelBayar();
        $this->assertSame(['Tunai, belum dibayar', 'QRIS, bukti sedang diperiksa', 'QRIS, lunas'], [$f('tunai', 'belum'), $f('qris', 'diperiksa'), $f('qris', 'lunas')]);
    }
}
