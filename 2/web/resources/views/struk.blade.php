@extends('layout')
@section('judul', 'Struk '.$pesanan->antrean())
@section('kelas', 'sempit')
@section('isi')
<div class="tumpuk"><article class="kotak struk">
<header><p class="nama">{{ $pesanan->kios->nama }}</p>@if ($pesanan->kios->lokasi)<p class="kecil redup">{{ $pesanan->kios->lokasi }}</p>@endif<p class="angka">{{ $pesanan->antrean() }}</p></header>
<table class="rinci"><tbody><tr><td>Tanggal</td><td>{{ $pesanan->created_at->translatedFormat('j F Y, H.i') }}</td></tr><tr><td>Pembeli</td><td>{{ $pesanan->pembeli->nama }}</td></tr><tr><td>Status</td><td>{{ $pesanan->labelStatus() }}</td></tr></tbody></table>
@include('komponen.rincian')
<p class="kecil redup" style="text-align:center">Nomor pesanan {{ $pesanan->id }}. Simpan struk ini sebagai bukti.</p></article>
<button class="tombol jangan-cetak" type="button" onclick="print()">Cetak atau simpan PDF</button></div>
@endsection
