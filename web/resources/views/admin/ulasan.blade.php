@extends('layout')
@section('judul', 'Ulasan')
@section('isi')
<div class="tumpuk"><a class="balik" href="{{ route('admin.beranda') }}">@include('komponen.ikon', ['nama' => 'balik']) Beranda</a><h1>Ulasan</h1><p class="redup">Sembunyikan ulasan yang kasar atau tidak pantas. Kritik biasa sebaiknya dibiarkan tampil.</p>
<nav class="saringan"><a href="{{ route('admin.ulasan') }}" @if (! $rendah) aria-current="true" @endif>Semua</a><a href="{{ route('admin.ulasan', ['rendah' => 1]) }}" @if ($rendah) aria-current="true" @endif>Bintang 1 dan 2</a></nav>
@if ($ulasan->isEmpty())<div class="kotak kosong"><h3>Tidak ada ulasan</h3><p>Belum ada ulasan untuk saringan ini.</p></div>@endif
<div class="kisi">@foreach ($ulasan as $u)<article class="kotak tumpuk" style="gap:.6rem">@include('komponen.ulasan')<form method="post" action="{{ route('admin.ulasan.sembunyikan', $u) }}">@csrf<button class="tombol lembut pendek" name="jadi" value="{{ $u->disembunyikan ? 0 : 1 }}">{{ $u->disembunyikan ? 'Tampilkan lagi' : 'Sembunyikan' }}</button></form></article>
@endforeach</div>@include('komponen.halaman', ['data' => $ulasan])</div>
@endsection
