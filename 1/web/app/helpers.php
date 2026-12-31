<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

function rupiah(int|float|string|null $angka): string
{
    return 'Rp'.number_format((float) $angka, 0, ',', '.');
}

/** Simpan gambar ke public/uploads dan hapus gambar lamanya. */
function simpanGambar(UploadedFile $file, string $folder, ?string $lama = null): string
{
    $nama = $file->hashName();
    $file->move(public_path('uploads/'.$folder), $nama);
    hapusGambar($lama);

    return 'uploads/'.$folder.'/'.$nama;
}

/** Isian teks dari pengguna. Isian yang bukan teks, misalnya larik, dianggap kosong. */
function isianTeks(mixed $isi): string
{
    return is_string($isi) ? trim($isi) : '';
}

/** "14.000" dan "Rp14.000" menjadi "14000". Tulisan lain dibiarkan, supaya ditolak pemeriksaan isian. */
function angkaRupiah(mixed $isi): mixed
{
    if (! is_string($isi)) {
        return $isi;
    }
    $angka = preg_replace('/^rp\.?\s*/i', '', trim($isi));

    return preg_match('/^\d{1,3}(\.\d{3})+$/', $angka) ? str_replace('.', '', $angka) : $angka;
}

function hapusGambar(?string $lokasi): void
{
    if ($lokasi && str_starts_with($lokasi, 'uploads/')) {
        File::delete(public_path($lokasi));
    }
}
