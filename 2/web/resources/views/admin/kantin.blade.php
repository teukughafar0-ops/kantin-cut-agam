@extends('layout')
@section('judul', 'Data kantin')
@section('galat-sendiri', '1')
@section('kelas', 'sempit')
@section('isi')
<form class="tumpuk" method="post" action="{{ route('admin.kios.simpan') }}">@csrf
<h1>Data kantin</h1>
@if (! app()->isLocal() && \Illuminate\Support\Facades\Hash::check('password', auth()->user()->password))<p class="pesan salah" style="margin:0">Kata sandi admin masih bawaan. <a href="{{ route('sandi') }}">Ganti sekarang</a>.</p>@endif
@include('komponen.ruas', ['nama' => 'nama_kios', 'label' => 'Nama kantin', 'nilai' => $kios->nama, 'atribut' => 'maxlength="60"'])
@include('komponen.ruas', ['nama' => 'kode', 'label' => 'Huruf di depan nomor antrean (contoh A)', 'nilai' => $kios->kode, 'atribut' => 'maxlength="2"'])
@include('komponen.ruas', ['nama' => 'lokasi', 'label' => 'Lokasi (boleh kosong)', 'nilai' => $kios->lokasi, 'wajib' => false, 'atribut' => 'maxlength="80"'])
@include('komponen.ruas', ['nama' => 'deskripsi', 'label' => 'Keterangan (boleh kosong)', 'nilai' => $kios->deskripsi, 'wajib' => false, 'atribut' => 'maxlength="150"'])
<h2 style="margin-top:.75rem">Akun penjual</h2>
@include('komponen.ruas', ['nama' => 'nama', 'label' => 'Nama penjual', 'nilai' => $kios->pemilik?->nama])
@include('komponen.ruas', ['nama' => 'email', 'label' => 'Email', 'tipe' => 'email', 'nilai' => $kios->pemilik?->email])
@if ($kios->exists)<p class="redup">Kata sandi penjual diatur ulang lewat menu Pengguna.</p>@else
@include('komponen.ruas', ['nama' => 'password', 'label' => 'Kata sandi (minimal 8 karakter)', 'tipe' => 'password', 'atribut' => 'minlength="8" autocomplete="new-password"'])
@endif
<button class="tombol">Simpan data kantin</button></form>
@endsection
