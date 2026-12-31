@extends('layout')
@section('judul', 'Akun')
@section('kelas', 'sempit')
@section('isi')
<div class="tumpuk"><h1>Akun</h1>
<div class="kotak"><h2>{{ auth()->user()->nama }}</h2><p class="redup">{{ auth()->user()->email }}</p></div>
<a class="tombol lembut" href="{{ route('sandi') }}">Ganti kata sandi</a>
<form method="post" action="{{ route('keluar') }}">@csrf<button class="tombol lembut">Keluar</button></form></div>
@endsection
