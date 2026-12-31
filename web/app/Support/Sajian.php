<?php

namespace App\Support;

use App\Models\Kios;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Promo;
use App\Models\Ulasan;

/** Bentuk data JSON yang dikirim ke aplikasi Flutter. */
class Sajian
{
    public static function kios(Kios $k): array
    {
        return [
            'id' => $k->id,
            'nama' => $k->nama,
            'kode' => $k->kode,
            'deskripsi' => $k->deskripsi,
            'lokasi' => $k->lokasi,
            'warna' => $k->hex(),
            'buka' => $k->sedangBuka(),
            'sakelar' => $k->buka,
            'keterangan_buka' => $k->keteranganBuka(),
            'rating' => $k->rating !== null ? round((float) $k->rating, 1) : null,
            'jumlah_ulasan' => (int) ($k->jumlah_ulasan ?? 0),
            'estimasi' => $k->estimasi(),
            'terima_qris' => $k->terimaQris(),
        ];
    }

    public static function menu(Menu $m, array $terjual = [], array $favorit = []): array
    {
        return [
            'id' => $m->id,
            'nama' => $m->nama,
            'kategori' => $m->kategori,
            'harga' => $m->harga,
            'deskripsi' => $m->deskripsi,
            'foto' => $m->foto ? asset($m->foto) : null,
            'foto_asli' => $m->fotoAsli(),
            'tersedia' => $m->bisaDipesan(),
            'sakelar' => $m->tersedia,
            'stok' => $m->stok,
            'terjual' => $terjual[$m->id] ?? 0,
            'favorit' => in_array($m->id, $favorit, true),
            'grup' => $m->grup->filter(fn ($g) => $g->pilihan->isNotEmpty())->map(fn ($g) => [
                'nama' => $g->nama,
                'jenis' => $g->jenis,
                'pilihan' => $g->pilihan->map(fn ($p) => $p->only(['id', 'nama', 'harga', 'tersedia']))->values(),
            ])->values(),
        ];
    }

    public static function promo(Promo $p): array
    {
        return ['id' => $p->id, 'kode' => $p->kode, 'judul' => $p->judul(), 'syarat' => $p->syarat(), 'jenis' => $p->jenis,
            'nilai' => $p->nilai, 'maks_diskon' => $p->maks_diskon, 'minimal' => $p->minimal, 'aktif' => $p->aktif];
    }

    public static function ulasan(Ulasan $u): array
    {
        return ['id' => $u->id, 'nama' => $u->namaSingkat(), 'bintang' => $u->bintang, 'komentar' => $u->komentar,
            'balasan' => $u->balasan, 'waktu' => $u->created_at->translatedFormat('j F Y')];
    }

    public static function pesanan(Pesanan $p): array
    {
        $p->loadMissing(['kios', 'item', 'ulasan']);

        return [
            'id' => $p->id,
            'antrean' => $p->antrean(),
            'status' => $p->status,
            'label_status' => $p->labelStatus(),
            'metode' => $p->metode,
            'status_bayar' => $p->status_bayar,
            'label_bayar' => $p->labelBayar(),
            'subtotal' => $p->subtotal,
            'diskon' => $p->diskon,
            'promo' => $p->promo_kode,
            'total' => $p->total,
            'perkiraan_siap' => $p->perkiraanSiap()?->format('H.i'),
            'linimasa' => $p->linimasa(),
            'bisa_diulas' => $p->bisaDiulas(),
            'bintang' => $p->ulasan?->bintang,
            'catatan' => $p->catatan,
            'alasan' => $p->alasan_batal,
            'di_depan' => $p->antreanDiDepan(),
            'bisa_batal' => $p->bisaDibatalkanPembeli(),
            'bisa_dimasak' => $p->bisaDimasak(),
            'otomatis' => $p->otomatis,
            'qris' => $p->metode === 'qris' ? $p->gambarQris() : null,
            'tidak_diambil' => $p->bisaDitandaiTidakDiambil(),
            'pengembalian' => $p->pengembalian,
            'label_pengembalian' => $p->labelPengembalian(),
            'ada_bukti' => $p->bukti_bayar !== null,
            'waktu' => $p->created_at->translatedFormat('j F Y, H.i'),
            'kios' => self::kios($p->kios),
            'item' => $p->item->map(fn ($i) => $i->only(['nama_menu', 'opsi', 'jumlah', 'subtotal', 'kunci']))->values(),
        ];
    }
}
