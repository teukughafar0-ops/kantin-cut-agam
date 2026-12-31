@extends('layout')
@section('judul', 'Promo')
@section('galat-sendiri', '1')
@section('isi')
<div class="tumpuk lega"><h1>Promo</h1><div class="dua">
<section class="tumpuk">
@forelse ($promo as $p)
@php($jalan = $p->aktif && $p->mulai->lte(today()) && $p->sampai->gte(today()))
<div class="kotak baris"><div class="isi"><span class="kupon">{{ $p->kode }}</span><p class="tebal" style="margin-top:.5rem">{{ $p->judul() }}</p><p class="kecil redup">{{ $p->syarat() }}</p><p class="kecil">Dipakai {{ $p->terpakai() }}{{ $p->kuota ? ' dari '.$p->kuota : '' }} kali. {{ $jalan ? 'Sedang berjalan' : (! $p->aktif ? 'Dihentikan' : ($p->mulai->gt(today()) ? 'Belum mulai' : 'Sudah berakhir')) }}.</p></div>
<form method="post" action="{{ route('penjual.promo.aktif', $p) }}">@csrf<button class="tombol lembut pendek" name="jadi" value="{{ $p->aktif ? 0 : 1 }}">{{ $p->aktif ? 'Hentikan' : 'Nyalakan' }}</button></form></div>
@empty<div class="kotak kosong"><h3>Belum ada promo</h3><p>Buat promo pertama untuk menarik pembeli di jam sepi.</p></div>
@endforelse
</section>
<form class="kotak tumpuk" method="post" action="{{ route('penjual.promo') }}">@csrf<h2>Buat promo</h2>
@include('komponen.ruas', ['nama' => 'kode', 'label' => 'Kode (huruf dan angka)', 'atribut' => 'maxlength="15" placeholder="HEMAT5"'])
<fieldset class="pilihan"><legend>Jenis potongan</legend><label><input type="radio" name="jenis" value="nominal" @checked(old('jenis', 'nominal') === 'nominal')><span class="tebal">Rupiah</span></label><label><input type="radio" name="jenis" value="persen" @checked(old('jenis') === 'persen')><span class="tebal">Persen</span></label></fieldset>
<div class="saring">@include('komponen.ruas', ['nama' => 'nilai', 'label' => 'Potongan', 'rupiah' => true])
@include('komponen.ruas', ['nama' => 'minimal', 'label' => 'Belanja minimal', 'rupiah' => true])</div>
@include('komponen.ruas', ['nama' => 'maks_diskon', 'label' => 'Potongan terbesar, khusus persen (boleh kosong)', 'rupiah' => true, 'wajib' => false])
<div class="saring">@include('komponen.ruas', ['nama' => 'mulai', 'label' => 'Mulai', 'tipe' => 'date', 'nilai' => today()->toDateString()])
@include('komponen.ruas', ['nama' => 'sampai', 'label' => 'Sampai', 'tipe' => 'date', 'nilai' => today()->addWeek()->toDateString()])</div>
@include('komponen.ruas', ['nama' => 'kuota', 'label' => 'Kuota pemakaian (boleh kosong)', 'tipe' => 'number', 'wajib' => false, 'atribut' => 'min="1" inputmode="numeric"'])
<label class="centang"><input type="checkbox" name="sekali" value="1" @checked(old('sekali'))> Satu mahasiswa hanya bisa memakai sekali</label>
<button class="tombol">Buat promo</button></form></div></div>
@endsection
