<?php

namespace App\Http\Controllers;

use App\Models\Kios;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminKiosController extends Controller
{
    /** Data kantin. Kalau belum ada (pemasangan baru), formulirnya kosong dan sekaligus membuat akun penjual. */
    public function form()
    {
        return view('admin.kantin', ['kios' => Kios::utama()?->load('pemilik') ?? new Kios(['nama' => config('app.name'), 'kode' => 'A'])]);
    }

    public function simpan(Request $request)
    {
        $lama = Kios::utama();
        $request->merge(['kode' => strtoupper(isianTeks($request->input('kode')))]);
        $data = $request->validate([
            'nama_kios' => ['required', 'string', 'max:60'],
            'kode' => ['required', 'alpha:ascii', 'max:2', Rule::unique('kios', 'kode')->ignore($lama)],
            'lokasi' => ['nullable', 'string', 'max:80'],
            'deskripsi' => ['nullable', 'string', 'max:150'],
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($lama?->user_id)],
            'password' => $lama ? ['exclude'] : ['required', 'string', 'min:8'],
        ]);

        // Kode tercetak di nomor antrean, jadi tidak boleh berubah saat ada yang sedang menunggu.
        if ($lama && $lama->kode !== $data['kode'] && $lama->pesanan()->whereIn('status', ['menunggu', 'diproses', 'siap'])->exists()) {
            return back()->withInput()->withErrors(['kode' => 'Masih ada pesanan berjalan dengan kode '.$lama->kode.'. Ganti setelah semuanya selesai.']);
        }

        DB::transaction(function () use ($data, $lama) {
            $akun = ['nama' => $data['nama'], 'email' => $data['email']];
            $isi = ['nama' => $data['nama_kios'], 'kode' => $data['kode'], 'lokasi' => $data['lokasi'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null];

            if ($lama) {
                $lama->pemilik->update($akun);
                $lama->update($isi);
            } else {
                User::create($akun + ['password' => $data['password'], 'peran' => 'penjual', 'harus_ganti_sandi' => true])
                    ->kios()->create($isi + ['warna' => 'hijau', 'buka' => false]);
            }
        });

        return redirect()->route('admin.kios')->with('info', $lama
            ? 'Data kantin disimpan.'
            : 'Kantin dibuat. Penjual bisa masuk, mengganti kata sandi, dan mengisi menu.');
    }
}
