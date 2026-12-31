@extends('layout')
@section('judul', 'Akun')
@section('galat-sendiri', '1')
@section('kelas', 'sempit')
@section('isi')
@php($u = auth()->user())
<div class="tumpuk"><h1>Akun</h1>
<div class="kotak profil"><span class="huruf" aria-hidden="true">{{ mb_strtoupper(mb_substr($u->nama, 0, 1)) }}</span><div class="isi" style="overflow-wrap:anywhere"><h2>{{ $u->nama }}</h2><p class="redup">NIM {{ $u->nim }}</p><p class="redup">{{ $u->email }}</p></div></div>
@if ($ringkas['pesanan'])
<section class="kotak"><h2>Ringkasan</h2><table class="rinci"><tbody>
<tr><td>Pesanan selesai</td><td class="tebal">{{ $ringkas['pesanan'] }}</td></tr>
<tr><td>Total belanja</td><td class="tebal">{{ rupiah($ringkas['belanja']) }}</td></tr>
@if ($ringkas['hemat'])<tr><td>Hemat dari promo</td><td class="tebal">{{ rupiah($ringkas['hemat']) }}</td></tr>@endif
<tr><td>Paling sering dipesan</td><td class="tebal">{{ $ringkas['andalan'] }}</td></tr>
<tr><td>Bergabung</td><td class="tebal">{{ $u->created_at->translatedFormat('F Y') }}</td></tr></tbody></table>
<a class="tombol lembut" style="margin-top:.75rem" href="{{ route('pesanan') }}">Lihat riwayat pesanan</a></section>
@else<div class="kotak"><h2>Ringkasan</h2><p class="redup">Belum ada pesanan yang selesai.</p></div>@endif
<form class="kotak tumpuk" method="post" action="{{ route('akun') }}">@csrf<h2>Ubah nama</h2>
@include('komponen.ruas', ['nama' => 'nama', 'label' => 'Nama lengkap', 'nilai' => $u->nama, 'atribut' => 'maxlength="100" autocomplete="name"'])
<p class="kecil redup">Nama ini dilihat penjual saat kamu mengambil pesanan. NIM dan email tidak bisa diubah.</p>
<button class="tombol">Simpan nama</button></form>
<a class="tombol lembut" href="{{ route('sandi') }}">Ganti kata sandi</a>
<form method="post" action="{{ route('keluar') }}">@csrf<button class="tombol lembut">Keluar</button></form></div>
@endsection
