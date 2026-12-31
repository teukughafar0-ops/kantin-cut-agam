@extends('layout')
@section('judul', 'Ulasan')
@section('isi')
<div class="tumpuk"><div class="baris pisah"><h1>Ulasan</h1>@include('komponen.nilai', ['rating' => $kios->rating, 'jumlah' => $kios->jumlah_ulasan])</div>
@if ($ulasan->isEmpty())<div class="kotak kosong"><h3>Belum ada ulasan</h3><p>Ulasan muncul setelah pembeli mengambil pesanan dan memberi nilai.</p></div>@endif
<div class="kisi">@foreach ($ulasan as $u)<article class="kotak tumpuk" style="gap:.6rem">@include('komponen.ulasan')
<p class="kecil redup">{{ $u->pesanan->antrean() }}, {{ $u->pesanan->item->pluck('nama_menu')->implode(', ') }}{{ $u->disembunyikan ? ". Disembunyikan admin" : "" }}</p>
@if (! $u->balasan)<form class="tumpuk" style="gap:.5rem" method="post" action="{{ route('penjual.ulasan.balas', $u) }}">@csrf<div class="ruas"><label for="b{{ $u->id }}">Balas {{ $u->namaSingkat() }}</label><input id="b{{ $u->id }}" name="balasan" maxlength="300" required></div><button class="tombol lembut">Kirim balasan</button></form>@endif</article>
@endforeach</div>
@include('komponen.halaman', ['data' => $ulasan])</div>
@endsection
