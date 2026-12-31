@extends('layout')
@section('judul', 'Lupa kata sandi')
@section('kelas', 'gerbang')
@section('galat-sendiri', '1')
@section('isi')
<div class="pembuka songket"><img src="{{ asset('img/ikon-192.png') }}" alt=""><p class="nama">{{ config('app.name') }}</p><p>Pesan dari kelas, ambil saat pesananmu siap.</p></div>
<div class="formulir"><div class="tumpuk lega">
<div><h1>Lupa kata sandi</h1><p class="redup">Admin akan memberi kata sandi sementara setelah memeriksa kartu mahasiswamu.</p></div>
<form class="tumpuk" method="post" action="{{ route('lupa') }}">@csrf
@include('komponen.ruas', ['nama' => 'email', 'label' => 'Email akunmu', 'tipe' => 'email', 'atribut' => 'autocomplete="email"'])
<button class="tombol">Kirim permintaan</button>
</form>
<p><a class="tebal" href="{{ route('masuk') }}">Kembali ke halaman masuk</a></p>
</div></div>
@endsection
