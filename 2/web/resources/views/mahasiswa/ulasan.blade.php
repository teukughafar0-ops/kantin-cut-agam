@extends('layout')
@section('judul', 'Ulasan')
@section('kelas', 'sempit')
@section('isi')
<div class="tumpuk">
<a class="balik" href="{{ route('kantin') }}">@include('komponen.ikon', ['nama' => 'balik']) Semua menu</a>
<h1>Ulasan</h1>
@if (! $kios->jumlah_ulasan)<div class="kotak kosong"><h3>Belum ada ulasan</h3><p>Jadilah yang pertama menilai setelah pesananmu diambil.</p></div>
@else
<div class="kotak sebaran"><div><p class="angka" style="font-size:3.25rem">{{ number_format((float) $kios->rating, 1, ',', '.') }}</p>@include('komponen.bintang', ['n' => (int) round($kios->rating)])<p class="kecil redup">{{ $kios->jumlah_ulasan }} penilaian</p></div>
<div>@for ($b = 5; $b >= 1; $b--)<div class="batang"><span>{{ $b }}</span><i><b style="width:{{ round(($sebaran[$b] ?? 0) / $kios->jumlah_ulasan * 100) }}%"></b></i><span>{{ $sebaran[$b] ?? 0 }}</span></div>@endfor</div></div>
@foreach ($ulasan as $u)<article class="kotak tumpuk" style="gap:.5rem">@include('komponen.ulasan')<p class="kecil redup">{{ $u->pesanan->item->pluck('nama_menu')->implode(', ') }}</p></article>
@endforeach
@include('komponen.halaman', ['data' => $ulasan])
@endif
</div>
@endsection
