@extends('layout')
@section('judul', 'Beranda')
@section('isi')
<div class="tumpuk lega">
<header class="sampul songket" style="--k:var(--zamrud)"><div class="baris pisah" style="align-items:start"><div><h1>{{ $kios->nama }}</h1><p>{{ $kios->keteranganBuka() }}</p></div><form method="post" action="{{ route('penjual.kios.buka') }}">@csrf<button class="tombol emas pendek" name="jadi" value="{{ $kios->buka ? 0 : 1 }}">{{ $kios->buka ? ($kios->ikut_jadwal ? 'Tutup sementara' : 'Tutup kantin') : 'Buka kantin' }}</button></form></div>
<p style="margin-top:1.25rem">Penjualan hari ini</p><p class="angka omzet" style="color:var(--emas)">{{ rupiah($omzet) }}</p>
<p>{{ $selesai }} pesanan selesai.@if ($omzet_lalu) {{ now()->translatedFormat('l') }} lalu: {{ rupiah($omzet_lalu) }}.@endif</p></header>
<div class="petak"><a href="{{ route('penjual.pesanan') }}"><b>{{ $menunggu }}</b>Menunggu</a><a href="{{ route('penjual.pesanan') }}"><b>{{ $diproses }}</b>Disiapkan</a><a href="{{ route('penjual.pesanan') }}"><b>{{ $siap }}</b>Siap diambil</a><a href="{{ route('penjual.pesanan', ['tampil' => 'pengembalian']) }}" @if ($perlu_dikembalikan) class="perhatian" @endif><b>{{ $perlu_dikembalikan }}</b>Perlu dikembalikan</a></div>
<div class="kisi">
<section class="kotak tumpuk"><div class="baris pisah"><h2>Ulasan</h2><a href="{{ route('penjual.ulasan') }}">Lihat semua</a></div><p>@include('komponen.nilai', ['rating' => $kios->rating, 'jumlah' => $kios->jumlah_ulasan])</p>@if ($belumDibalas)<p class="kecil redup">{{ $belumDibalas }} ulasan belum dibalas</p>@endif
@foreach ($ulasan as $u)<div class="garis-atas tumpuk" style="gap:.35rem">@include('komponen.ulasan')</div>@endforeach</section>
<section class="kotak"><h2>Terlaris 30 hari</h2>@if ($laris->isEmpty())<p class="redup">Belum ada penjualan.</p>@else<table class="rinci"><tbody>@foreach ($laris as $m)<tr><td>{{ $m->nama }}</td><td>{{ $terjual[$m->id] }} terjual</td></tr>@endforeach</tbody></table>@endif</section>
<section class="kotak"><h2>Stok menipis</h2>@if ($menipis->isEmpty())<p class="redup">Semua stok masih aman.</p>@else<table class="rinci"><tbody>@foreach ($menipis as $m)<tr><td>{{ $m->nama }}</td><td class="tebal sisa">{{ $m->stok ? 'Tinggal '.$m->stok : 'Habis' }}</td></tr>@endforeach</tbody></table><a class="tombol lembut" style="margin-top:.75rem" href="{{ route('penjual.menu') }}">Isi stok</a>@endif</section>
<section class="kotak tumpuk"><h2>Promo</h2><p class="redup">{{ $promoAktif ? $promoAktif.' promo sedang berjalan.' : 'Belum ada promo yang berjalan.' }}</p><a class="tombol lembut" href="{{ route('penjual.promo') }}">Kelola promo</a></section>
</div></div>
@endsection
