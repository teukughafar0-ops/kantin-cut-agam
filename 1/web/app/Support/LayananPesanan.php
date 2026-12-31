<?php

namespace App\Support;

use App\Models\Kios;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Aturan pesanan. Dipakai bersama oleh halaman web dan API untuk Flutter. */
class LayananPesanan
{
    public const AKSI = ['terima_bayar', 'tolak_bayar', 'masak', 'siap', 'selesai', 'tidak_diambil', 'batal'];

    /** @param array<string, int> $isi [kunci => jumlah], lihat Keranjang */
    public static function buat(User $user, Kios $kios, array $isi, string $metode, ?string $catatan, ?int $promoId = null): Pesanan
    {
        $pesanan = DB::transaction(function () use ($user, $kios, $isi, $metode, $catatan, $promoId) {
            // Baris pembeli dikunci supaya batas pesanan tunai tidak bisa dilewati dengan menekan berulang.
            User::lockForUpdate()->findOrFail($user->id);

            // Baris kios dikunci supaya dua pesanan bersamaan tidak mendapat nomor yang sama.
            $kios = Kios::lockForUpdate()->findOrFail($kios->id);

            if (! $kios->bisaDipesan()) {
                throw ValidationException::withMessages(['kios' => $kios->nama.' sedang tutup.']);
            }
            if ($metode === 'qris' && ! $kios->terimaQris()) {
                throw ValidationException::withMessages(['metode' => $kios->nama.' belum menerima QRIS. Pilih tunai.']);
            }

            $metode === 'tunai' ? self::periksaTunai($user) : self::periksaQris($user);

            // Baris menu dikunci supaya stok terakhir tidak terjual dua kali.
            // Harga selalu diambil dari database, bukan dari HP pembeli.
            $menu = $kios->menu()->whereIn('id', array_map(fn ($k) => Keranjang::menuId((string) $k), array_keys($isi)))
                ->lockForUpdate()->with('grup.pilihan')->get();
            $baris = Keranjang::uraikan($isi, $menu);

            if ($baris->isEmpty()) {
                throw ValidationException::withMessages(['kios' => 'Belum ada menu dari '.$kios->nama.' di keranjang.']);
            }
            if ($masalah = $baris->pluck('masalah')->filter()->first()) {
                throw ValidationException::withMessages(['kios' => $masalah]);
            }

            $subtotal = $baris->sum(fn ($b) => $b->harga * $b->jumlah);
            // Promo dikunci supaya kuota terakhir tidak terpakai dua kali.
            $promo = $promoId ? $kios->promo()->lockForUpdate()->find($promoId) : null;
            if ($promoId && ! $promo) {
                throw ValidationException::withMessages(['promo' => 'Promo tidak ditemukan.']);
            }
            if ($masalah = $promo?->masalah($user, $subtotal)) {
                throw ValidationException::withMessages(['promo' => $masalah]);
            }
            $diskon = $promo?->hitung($subtotal) ?? 0;

            $pesanan = Pesanan::create([
                'user_id' => $user->id,
                'kios_id' => $kios->id,
                'tanggal' => today()->toDateString(),
                'nomor' => 1 + (int) $kios->pesanan()->whereDate('tanggal', today())->max('nomor'),
                'metode' => $metode,
                'otomatis' => $metode === 'qris' && Midtrans::aktif(),
                'catatan' => $catatan,
                'promo_id' => $promo?->id,
                'promo_kode' => $promo?->kode,
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total' => $subtotal - $diskon,
            ]);

            $pesanan->item()->createMany($baris->map(fn ($b) => [
                'menu_id' => $b->menu->id,
                'kunci' => $b->kunci,
                'nama_menu' => $b->menu->nama,
                'opsi' => $b->opsi === '' ? null : mb_substr($b->opsi, 0, 255),
                'harga' => $b->harga,
                'jumlah' => $b->jumlah,
                'subtotal' => $b->harga * $b->jumlah,
                'potong_stok' => $b->menu->stok !== null,
            ])->all());

            foreach ($baris->groupBy(fn ($b) => $b->menu->id) as $id => $kelompok) {
                Menu::whereKey($id)->whereNotNull('stok')->decrement('stok', $kelompok->sum('jumlah'));
            }

            return $pesanan;
        });

        Midtrans::segarkan($pesanan);

        return $pesanan;
    }

    /** Cegah kerugian penjual karena pesanan tunai yang dimasak lalu tidak diambil. */
    private static function periksaTunai(User $user): void
    {
        $pelanggaran = $user->pesanan()->where('tidak_diambil', true)
            ->where('tanggal', '>=', today()->subDays(config('kantin.tidak_diambil_hari'))->toDateString())->count();
        if ($pelanggaran >= config('kantin.tidak_diambil_maks')) {
            throw ValidationException::withMessages(['metode' => 'Kamu '.$pelanggaran.' kali tidak mengambil pesanan. Untuk sementara, pesan dengan QRIS.']);
        }

        $berjalan = $user->pesanan()->where('metode', 'tunai')->where('status_bayar', '!=', 'lunas')
            ->whereIn('status', ['menunggu', 'diproses', 'siap'])->count();
        if ($berjalan >= config('kantin.tunai_aktif_maks')) {
            throw ValidationException::withMessages(['metode' => 'Masih ada '.$berjalan.' pesanan tunai yang belum diambil. Ambil dulu, atau bayar dengan QRIS.']);
        }
    }

    /** Pesanan QRIS yang tidak dibayar tetap menahan stok, jadi jumlahnya dibatasi. */
    private static function periksaQris(User $user): void
    {
        $belum = $user->pesanan()->where('metode', 'qris')->where('status', 'menunggu')->where('status_bayar', 'belum')->count();
        if ($belum >= config('kantin.qris_belum_maks')) {
            throw ValidationException::withMessages(['metode' => 'Masih ada '.$belum.' pesanan QRIS yang belum dibayar. Bayar atau batalkan dulu.']);
        }
    }

    public static function ulas(Pesanan $pesanan, int $bintang, ?string $komentar): Ulasan
    {
        return DB::transaction(function () use ($pesanan, $bintang, $komentar) {
            $p = Pesanan::lockForUpdate()->findOrFail($pesanan->id);

            if (! $p->bisaDiulas()) {
                throw ValidationException::withMessages(['bintang' => $p->status === 'selesai' ? 'Pesanan ini sudah kamu nilai.' : 'Pesanan bisa dinilai setelah diambil.']);
            }

            return Ulasan::create(['pesanan_id' => $p->id, 'user_id' => $p->user_id, 'kios_id' => $p->kios_id, 'bintang' => $bintang, 'komentar' => $komentar]);
        });
    }

    public static function kirimBukti(Pesanan $pesanan, UploadedFile $file): void
    {
        $sidik = hash_file('sha256', $file->getRealPath());
        // Bukti bayar disimpan di folder privat, bukan di folder public.
        $lokasi = $file->store('bukti', 'local');

        $masalah = DB::transaction(function () use ($pesanan, $lokasi, $sidik) {
            // Baris kios dikunci supaya bukti yang sama tidak lolos saat dikirim bersamaan untuk dua pesanan.
            Kios::lockForUpdate()->findOrFail($pesanan->kios_id);
            $p = Pesanan::lockForUpdate()->findOrFail($pesanan->id);

            if ($p->metode !== 'qris' || $p->otomatis || $p->status !== 'menunggu' || $p->status_bayar !== 'belum') {
                return 'Pesanan ini tidak menunggu pembayaran lagi.';
            }
            if (Pesanan::where('sidik_bukti', $sidik)->where('id', '!=', $p->id)->where('status_bayar', '!=', 'belum')->exists()) {
                return 'Bukti ini sudah dipakai untuk pesanan lain. Kirim bukti pembayaran yang baru.';
            }
            $p->update(['bukti_bayar' => $lokasi, 'sidik_bukti' => $sidik, 'status_bayar' => 'diperiksa', 'alasan_batal' => null]);

            return null;
        });

        if ($masalah) {
            Storage::disk('local')->delete($lokasi);
            throw ValidationException::withMessages(['bukti' => $masalah]);
        }
    }

    public static function batalOlehPembeli(Pesanan $pesanan): void
    {
        // Pastikan pembayaran belum masuk sebelum membatalkan.
        Midtrans::segarkan($pesanan, paksa: true);

        $berhasil = DB::transaction(function () use ($pesanan) {
            $p = Pesanan::lockForUpdate()->findOrFail($pesanan->id);

            return $p->bisaDibatalkanPembeli() && self::batalkan($p, 'Dibatalkan oleh pembeli.');
        });

        if (! $berhasil) {
            throw ValidationException::withMessages(['batal' => 'Pesanan sudah diproses, jadi tidak bisa dibatalkan.']);
        }

        Midtrans::matikan($pesanan);
    }

    public static function aksiPenjual(Pesanan $pesanan, string $aksi, ?string $alasan = null): void
    {
        $berhasil = DB::transaction(function () use ($pesanan, $aksi, $alasan) {
            $p = Pesanan::lockForUpdate()->findOrFail($pesanan->id);

            // Setiap aksi hanya berlaku dari status tertentu, supaya pesanan tidak melompat tahap.
            $ubah = match (true) {
                $aksi === 'terima_bayar' && $p->status === 'menunggu' && $p->status_bayar === 'diperiksa'
                    => ['status_bayar' => 'lunas'],
                $aksi === 'tolak_bayar' && $p->status === 'menunggu' && $p->status_bayar === 'diperiksa'
                    => ['status_bayar' => 'belum', 'alasan_batal' => 'Bukti bayar belum sesuai. Kirim ulang bukti yang benar.'],
                $aksi === 'masak' && $p->bisaDimasak() => ['status' => 'diproses', 'diproses_pada' => now()],
                $aksi === 'siap' && $p->status === 'diproses' => ['status' => 'siap', 'siap_pada' => now()],
                $aksi === 'selesai' && $p->status === 'siap' => ['status' => 'selesai', 'status_bayar' => 'lunas', 'selesai_pada' => now()],
                $aksi === 'tidak_diambil' && $p->bisaDitandaiTidakDiambil()
                    => ['status' => 'batal', 'dibatalkan_pada' => now(), 'tidak_diambil' => true, 'alasan_batal' => 'Pesanan tidak diambil.'],
                $aksi === 'batal' && $p->status === 'menunggu'
                    => self::batalkan($p, $alasan ?? 'Dibatalkan oleh penjual.'),
                default => null,
            };

            return is_array($ubah) ? $p->update($ubah) : (bool) $ubah;
        });

        if (! $berhasil) {
            throw ValidationException::withMessages(['aksi' => 'Status pesanan sudah berubah. Lihat daftar terbaru.']);
        }
        if ($aksi === 'batal' && $pesanan->status_bayar !== 'lunas') {
            Midtrans::matikan($pesanan);
        }
    }

    /**
     * Satu-satunya jalan untuk membatalkan pesanan yang belum dimasak: stok kembali,
     * dan uang yang terlanjur dibayar dicatat sebagai perlu dikembalikan.
     * Panggil di dalam transaksi dengan baris pesanan yang sudah dikunci.
     */
    public static function batalkan(Pesanan $p, string $alasan): bool
    {
        // Pesanan yang dibuat saat stok tanpa batas tidak pernah mengurangi stok, jadi tidak menambahnya juga.
        foreach ($p->item->where('potong_stok', true) as $item) {
            Menu::whereKey($item->menu_id)->whereNotNull('stok')->increment('stok', $item->jumlah);
        }

        return $p->update([
            'status' => 'batal',
            'dibatalkan_pada' => now(),
            'alasan_batal' => $alasan,
            'pengembalian' => $p->status_bayar === 'belum' ? null : 'perlu',
        ]);
    }

    public static function kembalikanUang(Pesanan $pesanan, string $cara, ?string $catatan): void
    {
        $berhasil = DB::transaction(function () use ($pesanan, $cara, $catatan) {
            $p = Pesanan::lockForUpdate()->findOrFail($pesanan->id);

            if ($p->pengembalian !== 'perlu') {
                return false;
            }
            // Pembayaran yang sudah dinyatakan lunas tidak bisa disebut tidak masuk.
            if ($cara === 'tidak_masuk' && $p->status_bayar === 'lunas') {
                throw ValidationException::withMessages(['cara' => 'Pembayaran ini sudah lunas, jadi uangnya harus dikembalikan.']);
            }

            return $p->update([
                'pengembalian' => 'selesai', 'cara_pengembalian' => $cara,
                'catatan_pengembalian' => $catatan, 'dikembalikan_pada' => now(),
            ]);
        });

        if (! $berhasil) {
            throw ValidationException::withMessages(['cara' => 'Pengembalian ini sudah dicatat.']);
        }
    }
}
