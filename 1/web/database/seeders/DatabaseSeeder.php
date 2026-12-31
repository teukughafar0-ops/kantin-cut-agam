<?php

namespace Database\Seeders;

use App\Models\Kios;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Semua nama, menu, dan pesanan di sini adalah data contoh. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(14);
        User::create(['nama' => 'Admin Kantin', 'email' => 'admin@kantin.test', 'password' => 'password', 'peran' => 'admin']);

        $mahasiswa = collect([['Budi Santoso', 'mahasiswa'], ['Citra Lestari', 'citra'], ['Dimas Pratama', 'dimas'], ['Eka Rahma', 'eka']])
            ->map(fn ($m, $i) => User::create([
                'nama' => $m[0], 'nim' => 'MHS00'.($i + 1), 'email' => $m[1].'@kantin.test', 'password' => 'password', 'peran' => 'mahasiswa',
            ]));

        $kios = User::create(['nama' => 'Penjual Cut Agam', 'email' => 'penjual@kantin.test', 'password' => 'password', 'peran' => 'penjual'])
            ->kios()->create(['nama' => 'Kantin Cut Agam', 'kode' => 'A', 'deskripsi' => 'Nasi, mi, geprek, kopi, dan camilan',
                'lokasi' => null, 'warna' => 'hijau', 'qris' => 'img/contoh-qris.png', 'buka' => true, 'menit_masak' => 10]);
        $menu = [
            ['Nasi ayam goreng', 'makanan', 15000, 'Dengan sambal dan lalapan', 'ayam-goreng'],
            ['Nasi telur balado', 'makanan', 11000, 'Telur bulat, sambal balado', 'telur-balado'],
            ['Nasi rendang', 'makanan', 20000, 'Satu potong rendang sapi', 'rendang'],
            ['Tempe mendoan', 'camilan', 5000, 'Isi tiga', 'mendoan'],
            ['Es teh manis', 'minuman', 4000, null, 'es-teh'],
            ['Bakso urat', 'makanan', 16000, 'Lima bakso, mi, dan bihun', 'bakso'],
            ['Mi ayam', 'makanan', 13000, 'Dengan sawi dan pangsit', 'mi-ayam'],
            ['Mi ayam bakso', 'makanan', 17000, 'Mi ayam plus dua bakso', 'mi-bakso'],
            ['Pangsit goreng', 'camilan', 6000, 'Isi lima', 'pangsit'],
            ['Es jeruk', 'minuman', 6000, null, 'es-jeruk'],
            ['Ayam geprek', 'makanan', 14000, 'Dengan nasi dan sambal bawang', 'geprek'],
            ['Geprek keju', 'makanan', 18000, 'Dengan nasi dan keju leleh', 'geprek-keju'],
            ['Kulit krispi', 'camilan', 8000, null, 'kulit'],
            ['Air mineral', 'minuman', 4000, 'Botol 600 ml', 'air'],
            ['Kopi susu gula aren', 'minuman', 12000, 'Dingin', 'kopi-susu'],
            ['Kopi hitam', 'minuman', 7000, 'Panas', 'kopi-hitam'],
            ['Teh tarik', 'minuman', 9000, 'Panas atau dingin', 'teh-tarik'],
            ['Roti bakar cokelat', 'camilan', 10000, null, 'roti'],
            ['Pisang goreng', 'camilan', 8000, 'Isi empat', 'pisang'],
        ];
        foreach ($menu as [$n, $k, $h, $d, $f]) {
            $kios->menu()->create(['nama' => $n, 'kategori' => $k, 'harga' => $h, 'deskripsi' => $d, 'foto' => 'img/menu/'.$f.'.jpg']);
        }

        // Jam contoh sudah terisi, tetapi jadwalnya belum dinyalakan supaya aplikasi bisa dicoba kapan saja.
        foreach (range(1, 5) as $hari) {
            $kios->jadwal()->create(['hari' => $hari, 'buka' => '07:00', 'tutup' => '16:00']);
        }

        for ($mundur = 14; $mundur >= 1; $mundur--) {
            if (today()->subDays($mundur)->isWeekend()) {
                continue;
            }
            foreach (range(1, mt_rand(14, 24)) as $nomor) {
                $this->pesan($kios, $mahasiswa->random(), $mundur, $nomor, 'selesai', mt_rand(0, 1) ? 'qris' : 'tunai');
            }
        }

        // Akun contoh sudah ada sebelum pesanan pertamanya.
        User::query()->update(['created_at' => today()->subMonths(4)]);

        $pilihan = [
            'Ayam geprek' => [['Level pedas', 'satu', [['Tidak pedas', 0], ['Level 1', 0], ['Level 2', 0], ['Level 3', 1000]]], ['Tambahan', 'banyak', [['Keju', 4000], ['Telur dadar', 3000], ['Nasi tambah', 4000]]]],
            'Geprek keju' => [['Level pedas', 'satu', [['Tidak pedas', 0], ['Level 1', 0], ['Level 2', 0], ['Level 3', 1000]]]],
            'Teh tarik' => [['Suhu', 'satu', [['Panas', 0], ['Dingin', 1000]]]],
            'Kopi susu gula aren' => [['Gula', 'satu', [['Normal', 0], ['Sedikit gula', 0]]], ['Tambahan', 'banyak', [['Satu porsi espreso', 5000]]]],
        ];
        foreach ($pilihan as $nama => $daftarGrup) {
            foreach ($daftarGrup as [$grup, $jenis, $isi]) {
                Menu::firstWhere('nama', $nama)->grup()->create(['nama' => $grup, 'jenis' => $jenis])
                    ->pilihan()->createMany(array_map(fn ($p) => ['nama' => $p[0], 'harga' => $p[1]], $isi));
            }
        }
        Menu::where('nama', 'Nasi rendang')->update(['stok' => 12]);
        Menu::where('nama', 'Roti bakar cokelat')->update(['stok' => 3]);

        $kios->promo()->create(['kode' => 'HEMAT5', 'jenis' => 'nominal', 'nilai' => 5000, 'minimal' => 25000, 'mulai' => today(), 'sampai' => today()->addMonth(), 'sekali' => true]);
        $kios->promo()->create(['kode' => 'MAKAN20', 'jenis' => 'persen', 'nilai' => 20, 'maks_diskon' => 8000, 'minimal' => 20000, 'mulai' => today(), 'sampai' => today()->addDays(14), 'kuota' => 50]);
        $mahasiswa[0]->favorit()->attach(Menu::whereIn('nama', ['Nasi rendang', 'Kopi susu gula aren'])->pluck('id'));
        // Antrean hari ini. Akun Budi sengaja dikosongkan supaya enak dicoba.
        foreach ([[1, 'selesai', 'tunai'], [2, 'siap', 'tunai'], [3, 'diproses', 'tunai'], [1, 'menunggu', 'tunai']] as $i => [$m, $status, $metode]) {
            $this->pesan($kios, $mahasiswa[$m], 0, $i + 1, $status, $metode);
        }
    }

    private function pesan(Kios $kios, User $user, int $mundur, int $nomor, string $status, string $metode): void
    {
        // mt_rand dipakai supaya data contoh selalu sama.
        $semua = $kios->menu()->orderBy('id')->get();
        $pilih = collect([$semua[mt_rand(0, $semua->count() - 1)], $semua[mt_rand(0, $semua->count() - 1)]])->unique('id');
        $item = $pilih->map(function ($m) {
            $j = mt_rand(1, 2);

            return ['menu_id' => $m->id, 'kunci' => (string) $m->id, 'nama_menu' => $m->nama, 'harga' => $m->harga, 'jumlah' => $j, 'subtotal' => $j * $m->harga];
        });

        $p = Pesanan::create([
            'user_id' => $user->id, 'kios_id' => $kios->id, 'tanggal' => today()->subDays($mundur)->toDateString(), 'nomor' => $nomor,
            'status' => $status, 'metode' => $metode, 'status_bayar' => $status === 'selesai' ? 'lunas' : 'belum', 'subtotal' => $item->sum('subtotal'), 'total' => $item->sum('subtotal'),
        ]);
        $p->item()->createMany($item->values()->all());

        // Waktu contoh: ramai pada jam istirahat siang.
        $jam = $mundur > 0 ? today()->subDays($mundur)->setTime([8, 9, 10, 11, 12, 12, 12, 13, 13, 15][mt_rand(0, 9)], mt_rand(0, 59)) : now()->subMinutes(25 - 4 * $nomor);
        $p->timestamps = false;
        $p->forceFill([
            'created_at' => $jam, 'updated_at' => $jam,
            'diproses_pada' => $status === 'menunggu' ? null : $jam->copy()->addMinutes(3),
            'siap_pada' => in_array($status, ['siap', 'selesai'], true) ? $jam->copy()->addMinutes(12) : null,
            'selesai_pada' => $status === 'selesai' ? $jam->copy()->addMinutes(16) : null,
        ])->save();

        if ($mundur > 0 && mt_rand(1, 10) <= 6) {
            // Ulasan contoh membahas menu pertama yang memang dipesan: [pujian, keluhan].
            $khas = [
                'Nasi ayam goreng' => ['Ayamnya gurih, lalapannya segar.', 'Nasinya kurang hangat.'],
                'Nasi telur balado' => ['Baladonya pedas dan pas.', 'Telurnya kurang meresap.'],
                'Nasi rendang' => ['Rendangnya empuk dan bumbunya terasa.', 'Rendangnya agak keras.'],
                'Tempe mendoan' => ['Mendoannya masih hangat.', 'Mendoannya terlalu berminyak.'],
                'Es teh manis' => ['Es tehnya segar.', 'Es tehnya terlalu manis.'],
                'Bakso urat' => ['Baksonya kenyal, kuahnya gurih.', 'Kuahnya kurang panas.'],
                'Mi ayam' => ['Minya kenyal dan porsinya banyak.', 'Ayamnya sedikit.'],
                'Mi ayam bakso' => ['Lengkap dan mengenyangkan.', 'Kuahnya agak asin.'],
                'Pangsit goreng' => ['Pangsitnya renyah.', 'Pangsitnya sudah agak lembek.'],
                'Es jeruk' => ['Jeruknya terasa asli.', 'Es jeruknya terlalu asam.'],
                'Ayam geprek' => ['Pedasnya pas dan ayamnya renyah.', 'Sambalnya terlalu asin.'],
                'Geprek keju' => ['Kejunya banyak.', 'Kejunya sedikit.'],
                'Kulit krispi' => ['Kulitnya renyah sekali.', 'Kulitnya agak keras.'],
                'Air mineral' => ['Dingin dan segar.', 'Airnya tidak dingin.'],
                'Kopi susu gula aren' => ['Gula arennya terasa.', 'Kopinya terlalu manis.'],
                'Kopi hitam' => ['Kopinya mantap.', 'Kopinya terlalu pahit.'],
                'Teh tarik' => ['Teh tariknya lembut.', 'Teh tariknya terlalu manis.'],
                'Roti bakar cokelat' => ['Cokelatnya melimpah.', 'Rotinya agak gosong.'],
                'Pisang goreng' => ['Pisangnya manis dan hangat.', 'Pisangnya kurang matang.'],
            ][$item->first()['nama_menu']];
            $bintang = [5, 5, 5, 4, 4, 3, 5, 4, 2][mt_rand(0, 8)];
            $komentar = [
                5 => [$khas[0], $khas[0].' Cepat juga.', $khas[0].' Pasti pesan lagi.', $khas[0]],
                4 => [$khas[0], $khas[0].' Tapi agak lama waktu jam istirahat.', $khas[0].' Harganya pas untuk mahasiswa.'],
                3 => [$khas[1], $khas[1].' Selebihnya sudah enak.'],
                2 => [$khas[1]],
            ][$bintang];
            $u = Ulasan::create(['pesanan_id' => $p->id, 'user_id' => $user->id, 'kios_id' => $kios->id, 'bintang' => $bintang,
                'komentar' => $komentar[mt_rand(0, count($komentar) - 1)], 'balasan' => [2 => 'Mohon maaf, akan kami perbaiki.', 3 => 'Terima kasih masukannya.'][$bintang] ?? null]);
            $u->timestamps = false;
            $u->forceFill(['created_at' => $jam->copy()->addHour(), 'updated_at' => $jam->copy()->addHour()])->save();
        }
    }
}
