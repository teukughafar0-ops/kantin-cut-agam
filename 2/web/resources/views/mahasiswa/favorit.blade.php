@extends('layout')
@section('judul', 'Favorit')
@section('isi')
<div class="tumpuk"><h1>Favorit</h1>
@if ($menu->isEmpty())<div class="kotak kosong"><h3>Belum ada menu favorit</h3><p>Tekan tanda hati pada menu yang kamu suka supaya gampang dicari lagi.</p><a class="tombol" href="{{ route('kantin') }}">Lihat menu</a></div>
@else<div class="daftar lebar">@foreach ($menu as $m)@include('komponen.menu', [])
@endforeach</div>@endif</div>
<dialog class="foto-besar" data-dialog-foto aria-labelledby="judul-foto"><img src="data:," alt=""><div><h2 id="judul-foto"></h2><p class="redup"></p><p class="harga"></p><button type="button" class="tombol lembut">Tutup</button></div></dialog>
@endsection
