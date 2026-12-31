@extends('layout')
@section('judul', 'Keranjang')
@section('kelas', $kelompok->isEmpty() ? 'berbilah' : '')
@section('isi')
<div class="tumpuk lega">
<h1>Keranjang</h1>
@forelse ($kelompok as $g)
<section class="tumpuk" style="--k:{{ $g->kios->hex() }}">
<div class="dua">
<div class="daftar">
@foreach ($g->baris as $b)
<div class="menu @if ($b->masalah) habis @endif" style="--k:{{ $b->menu->hex() }}">@include('komponen.gambar', ['menu' => $b->menu])<div class="isi"><h3>{{ $b->menu->nama }}</h3>@if ($b->opsi)<p class="kecil redup">{{ $b->opsi }}</p>@endif<p class="harga">{{ rupiah($b->harga * $b->jumlah) }}</p>@if ($b->masalah)<p class="kecil tebal sisa">{{ $b->masalah }}</p>@endif</div>
@include('komponen.atur', ['nama' => $b->menu->nama, 'kunci' => $b->kunci, 'jumlah' => $b->jumlah])
</div>
@endforeach
</div>
@if (! $g->kios->bisaDipesan())<p class="pesan salah" style="margin:0">{{ $g->kios->keteranganBuka() }}. Pesanan belum bisa dikirim.</p>
@else
<form class="kotak tumpuk" method="post" action="{{ route('pesanan.buat', $g->kios) }}" data-sekali>@csrf
<fieldset class="pilihan"><legend>Cara bayar</legend>
<label><input type="radio" name="metode" value="tunai" checked><span class="tebal">Tunai</span><br><span class="kecil">Bayar saat ambil</span></label>
<label><input type="radio" name="metode" value="qris" @disabled(! $g->kios->terimaQris())><span class="tebal">QRIS</span><br><span class="kecil">{{ $g->kios->terimaQris() ? 'Bayar sekarang' : 'Belum tersedia' }}</span></label>
</fieldset>
<div class="ruas"><label for="catatan{{ $g->kios->id }}">Catatan (boleh kosong)</label><input id="catatan{{ $g->kios->id }}" name="catatan" maxlength="200" placeholder="Misalnya: sambal dipisah"></div>
@if ($g->promo->isNotEmpty())<fieldset class="opsi"><legend class="tebal">Promo</legend>
<label class="centang"><input type="radio" name="promo" value="" data-diskon="0" checked><span class="isi">Tanpa promo</span></label>
@foreach ($g->promo as $p)@php($sebab = $p->masalah(auth()->user(), $g->total))
<label class="centang @if ($sebab) redup @endif"><input type="radio" name="promo" value="{{ $p->id }}" data-diskon="{{ $p->hitung($g->total) }}" @disabled($sebab)><span class="isi"><span class="kupon">{{ $p->kode }}</span> {{ $p->judul() }}@if ($sebab)<br><span class="kecil">{{ $sebab }}</span>@endif</span>@if (! $sebab)<span class="tebal">−{{ rupiah($p->hitung($g->total)) }}</span>@endif</label>
@endforeach</fieldset>@endif
<table class="rinci" data-total="{{ $g->total }}"><tbody><tr><td>Subtotal {{ $g->jumlah }} item</td><td>{{ rupiah($g->total) }}</td></tr><tr data-baris-diskon hidden><td>Potongan promo</td><td data-potongan></td></tr><tr><td>Perkiraan siap</td><td>± {{ $g->kios->estimasi() }} menit</td></tr></tbody></table>
<div class="baris pisah"><span class="tebal">Total bayar</span><span class="angka" style="font-size:1.9rem" data-bayar>{{ rupiah($g->total) }}</span></div>
@if ($g->masalah)<p class="kecil tebal sisa">{{ $g->masalah }} Kurangi atau hapus dulu dari keranjang.</p>@endif
<button class="tombol emas" @disabled($g->masalah)>Kirim pesanan</button>
</form>
@endif
</div>
</section>
@empty
<div class="kotak kosong"><h3>Keranjang masih kosong</h3><p>Tekan tanda + pada menu yang kamu mau.</p><a class="tombol" href="{{ route('kantin') }}">Lihat menu</a></div>
@if ($saran->isNotEmpty())<section class="tumpuk bagian" style="gap:.6rem"><h2>Yang paling sering dipesan</h2><div class="daftar lebar">
@foreach ($saran as $m)@include('komponen.menu')
@endforeach
</div></section>@endif
@endforelse
</div>
@if ($kelompok->isEmpty())<div class="bilah" hidden><a class="tombol emas" href="{{ route('keranjang') }}"><span data-item></span><span>Lihat keranjang</span><span data-total></span></a></div>@endif
@endsection
