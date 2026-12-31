@extends('layout')
@section('judul', 'Masuk')
@section('kelas', 'gerbang')
@section('galat-sendiri', '1')
@section('isi')
<div class="pembuka songket"><img src="{{ asset('img/ikon-192.png') }}" alt=""><p class="nama">{{ config('app.name') }}</p><p>Pesan dari kelas, ambil saat pesananmu siap.</p></div>
<div class="formulir"><div class="tumpuk lega">
<h1>Masuk</h1>
<form class="tumpuk" method="post" action="{{ route('masuk') }}">@csrf
@include('komponen.ruas', ['nama' => 'email', 'label' => 'Email', 'tipe' => 'email', 'atribut' => 'autocomplete="email"'])
@include('komponen.ruas', ['nama' => 'password', 'label' => 'Kata sandi', 'tipe' => 'password', 'atribut' => 'autocomplete="current-password"'])
<button class="tombol">Masuk</button>
</form>
<p><a class="tebal" href="{{ route('lupa') }}">Lupa kata sandi?</a></p>
<p>Belum punya akun? <a class="tebal" href="{{ route('daftar') }}">Daftar sebagai mahasiswa</a></p>
</div></div>
@endsection
