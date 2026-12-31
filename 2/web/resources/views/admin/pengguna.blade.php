@extends('layout')
@section('judul', 'Pengguna')
@section('isi')
<div class="tumpuk"><h1>Pengguna</h1>
@if ($baru = session('sandi_baru'))
<div class="kotak tumpuk" style="border-color:var(--emas);background:#FBF6E8" role="status"><p>Kata sandi sementara untuk <strong>{{ $baru['nama'] }}</strong> ({{ $baru['email'] }}):</p>
<p class="sandi-baru">{{ $baru['sandi'] }}</p><p class="kecil">Catat sekarang, karena hanya tampil sekali. Pengguna wajib menggantinya setelah masuk.</p></div>
@endif
@if ($permintaan->isNotEmpty())
<section class="tumpuk" style="gap:.6rem"><h2>Meminta kata sandi baru</h2><p class="redup">Cocokkan dulu dengan kartu mahasiswa atau orangnya langsung.</p><div class="daftar lebar">
@foreach ($permintaan as $u)<div class="menu"><div class="isi"><h3>{{ $u->nama }}</h3><p class="kecil redup">{{ $u->nim ? 'NIM '.$u->nim : 'Penjual' }}, {{ $u->permintaanSandi->updated_at->diffForHumans() }}</p></div><div class="kelola">@include('admin.tombol-sandi')</div></div>@endforeach
</div></section>
@endif
<form class="cari" role="search" style="max-width:34rem">@include('komponen.ikon', ['nama' => 'cari'])<input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama, NIM, atau email" aria-label="Cari pengguna" style="border-color:#93A69D"></form>
@if ($pengguna->isEmpty())<div class="kotak kosong"><h3>Pengguna tidak ditemukan</h3><p>Coba cari dengan NIM atau email.</p></div>@else
<div class="daftar lebar">
@foreach ($pengguna as $u)
<div class="menu"><div class="isi"><h3>{{ $u->nama }}@if ($u->nonaktif) <span class="lampu merah">Nonaktif</span>@endif</h3><p class="kecil redup" style="overflow-wrap:anywhere">{{ $u->email }}</p><p class="kecil">{{ $u->peran === 'penjual' ? 'Penjual' : 'NIM '.$u->nim }}{{ $u->harus_ganti_sandi ? ', memakai sandi sementara' : '' }}</p></div><div class="kelola">@include('admin.tombol-sandi')</div></div>
@endforeach
</div>
@if ($pengguna->hasPages())<div class="baris pisah">@if ($pengguna->previousPageUrl())<a href="{{ $pengguna->previousPageUrl() }}">Sebelumnya</a>@else<span></span>@endif @if ($pengguna->nextPageUrl())<a href="{{ $pengguna->nextPageUrl() }}">Berikutnya</a>@endif</div>@endif
@endif
</div>
@endsection
