@extends('layout')
@section('judul', 'Daftar')
@section('kelas', 'gerbang')
@section('galat-sendiri', '1')
@section('isi')
<div class="pembuka songket"><img src="{{ asset('img/ikon-192.png') }}" alt=""><p class="nama">{{ config('app.name') }}</p><p>Pesan dari kelas, ambil saat pesananmu siap.</p></div>
<div class="formulir"><div class="tumpuk lega">
<h1>Daftar akun</h1>
<form class="tumpuk" method="post" action="{{ route('daftar') }}">@csrf
@include('komponen.ruas', ['nama' => 'nama', 'label' => 'Nama lengkap', 'atribut' => 'autocomplete="name"'])
@include('komponen.ruas', ['nama' => 'nim', 'label' => 'NIM'])
@include('komponen.ruas', ['nama' => 'email', 'label' => 'Email', 'tipe' => 'email', 'atribut' => 'autocomplete="email"'])
@include('komponen.ruas', ['nama' => 'password', 'label' => 'Kata sandi (minimal 8 karakter)', 'tipe' => 'password', 'atribut' => 'minlength="8" autocomplete="new-password"'])
@include('komponen.ruas', ['nama' => 'password_confirmation', 'label' => 'Ulangi kata sandi', 'tipe' => 'password', 'atribut' => 'autocomplete="new-password"'])
<button class="tombol">Daftar</button>
</form>
<p>Sudah punya akun? <a class="tebal" href="{{ route('masuk') }}">Masuk</a></p>
</div></div>
@endsection
