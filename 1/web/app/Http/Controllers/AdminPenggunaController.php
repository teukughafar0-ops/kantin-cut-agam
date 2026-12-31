<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminPenggunaController extends Controller
{
    public function index(Request $request)
    {
        $cari = isianTeks($request->query('cari'));
        $pola = '%'.addcslashes($cari, '%_\\').'%';

        $permintaan = User::with('permintaanSandi')->whereHas('permintaanSandi')->get()->sortBy('permintaanSandi.updated_at');
        $pengguna = User::with('kios')->where('peran', '!=', 'admin')
            ->when($cari !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nama', 'like', $pola)->orWhere('nim', 'like', $pola)->orWhere('email', 'like', $pola)))
            ->orderBy('nama')->paginate(30)->withQueryString();

        return view('admin.pengguna', compact('permintaan', 'pengguna', 'cari'));
    }

    /** Hanya akun mahasiswa. Pesanan yang sedang berjalan tetap dilayani. */
    public function ubahAktif(Request $request, User $user)
    {
        abort_unless($user->peran === 'mahasiswa', 404);
        $user->update(['nonaktif' => $this->tujuan($request, $user->nonaktif)]);
        if ($user->nonaktif) {
            $user->tokens()->delete();
        }

        return back()->with('info', 'Akun '.$user->nama.($user->nonaktif ? ' dinonaktifkan.' : ' diaktifkan lagi.'));
    }

    /** Buat kata sandi sementara. Hanya tampil sekali, dan pengguna wajib menggantinya. */
    public function resetSandi(User $user)
    {
        abort_if($user->peran === 'admin', 404);

        // Huruf dan angka yang mudah tertukar (l, 1, o, 0, i) tidak dipakai.
        $huruf = 'abcdefghjkmnpqrstuvwxyz23456789';
        $sandi = '';
        for ($i = 0; $i < 10; $i++) {
            $sandi .= $huruf[random_int(0, strlen($huruf) - 1)];
        }

        $user->update(['password' => $sandi, 'harus_ganti_sandi' => true]);
        $user->tokens()->delete();
        $user->permintaanSandi()->delete();

        return redirect()->route('admin.pengguna')->with('sandi_baru', ['nama' => $user->nama, 'email' => $user->email, 'sandi' => $sandi]);
    }
}
