@extends('layout')
@section('judul', 'Ganti kata sandi')
@section('galat-sendiri', '1')
@section('kelas', 'sempit')
@section('isi')
<form class="tumpuk" method="post" action="{{ route('sandi') }}">@csrf
<h1>Ganti kata sandi</h1>
@if (auth()->user()->harus_ganti_sandi)<p class="pesan info" style="margin:0">Kamu memakai kata sandi sementara. Buat kata sandi baru untuk melanjutkan.</p>@endif
@include('komponen.ruas', ['nama' => 'sandi_lama', 'label' => 'Kata sandi sekarang', 'tipe' => 'password', 'atribut' => 'autocomplete="current-password"'])
@include('komponen.ruas', ['nama' => 'password', 'label' => 'Kata sandi baru (minimal 8 karakter)', 'tipe' => 'password', 'atribut' => 'minlength="8" autocomplete="new-password"'])
@include('komponen.ruas', ['nama' => 'password_confirmation', 'label' => 'Ulangi kata sandi baru', 'tipe' => 'password', 'atribut' => 'autocomplete="new-password"'])
<button class="tombol">Simpan kata sandi</button></form>
@endsection
