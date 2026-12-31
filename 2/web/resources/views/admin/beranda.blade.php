@extends('layout')
@section('judul', 'Beranda')
@section('isi')
<div class="tumpuk lega">
<header class="sampul songket"><h1>Ringkasan hari ini</h1><p style="margin-top:1rem">Penjualan kantin</p><p class="angka omzet" style="color:var(--emas)">{{ rupiah($omzet) }}</p><p>{{ $selesai }} pesanan selesai, {{ $batal }} batal.@if ($omzet_lalu) {{ now()->translatedFormat('l') }} lalu: {{ rupiah($omzet_lalu) }}.@endif</p></header>
<div class="petak"><div><b>{{ $menunggu }}</b>Menunggu</div><div><b>{{ $diproses }}</b>Disiapkan</div><div><b>{{ $siap }}</b>Siap diambil</div><a href="{{ route('admin.pengguna') }}" @if ($permintaan) class="perhatian" @endif><b>{{ $permintaan }}</b>Minta sandi baru</a></div>
<div class="dua"><section class="kotak tumpuk"><h2>Kantin</h2>@if ($kios)<table class="rinci"><tbody><tr><td>Penilaian</td><td>@include('komponen.nilai', ['rating' => $kios->rating, 'jumlah' => $kios->jumlah_ulasan])</td></tr><tr><td>Sekarang</td><td>{{ $kios->keteranganBuka() }}</td></tr><tr><td>Antrean</td><td>{{ $kios->antrean }} pesanan</td></tr><tr><td>Perkiraan siap</td><td>± {{ $kios->estimasi() }} menit</td></tr></tbody></table><a class="tombol lembut" href="{{ route('admin.laporan') }}">Lihat laporan</a>@else<p class="redup">Data kantin belum diisi.</p><a class="tombol" href="{{ route('admin.kios') }}">Isi data kantin</a>@endif</section>
<section class="kotak tumpuk"><div class="baris pisah"><h2>Ulasan terbaru</h2><a href="{{ route('admin.ulasan') }}">Lihat semua</a></div>@forelse ($ulasan as $u)<div class="garis-atas tumpuk" style="gap:.35rem">@include('komponen.ulasan')</div>@empty<p class="redup">Belum ada ulasan.</p>@endforelse</section></div>
</div>
@endsection
