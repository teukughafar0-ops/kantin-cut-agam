@extends('layout')
@section('judul', $menu->nama)
@section('kelas', 'sempit')
@section('isi')
<form class="tumpuk" method="post" action="{{ route('keranjang.tambah', $menu) }}" style="--k:{{ $menu->hex() }}" data-hitung="{{ $menu->harga }}">@csrf
<a class="balik" href="{{ route('kantin') }}">@include('komponen.ikon', ['nama' => 'balik']) Semua menu</a>
<div class="kepala-menu">@include('komponen.gambar', ['menu' => $menu])<div class="isi"><h1 style="font-size:1.8rem">{{ $menu->nama }}</h1>@if ($menu->deskripsi)<p class="redup">{{ $menu->deskripsi }}</p>@endif<p class="harga">{{ rupiah($menu->harga) }}</p>@if ($menu->stok !== null)<p class="kecil tebal sisa">Tinggal {{ $menu->stok }}</p>@endif</div></div>
@foreach ($menu->grup as $g)
@if ($g->pilihan->isNotEmpty())
<fieldset class="kotak opsi"><legend class="tebal">{{ $g->nama }} <span class="kecil redup">{{ $g->jenis === 'satu' ? 'Pilih satu' : 'Boleh lebih dari satu' }}</span></legend>
@foreach ($g->pilihan as $o)
<label class="centang @if (! $o->tersedia) redup @endif"><input type="{{ $g->jenis === 'satu' ? 'radio' : 'checkbox' }}" name="grup[{{ $g->id }}][]" value="{{ $o->id }}" data-harga="{{ $o->harga }}" @if ($g->jenis === 'satu') required @endif @disabled(! $o->tersedia) @checked(in_array($o->id, old("grup.$g->id", [])))><span class="isi">{{ $o->nama }}</span><span>{{ ! $o->tersedia ? 'Habis' : ($o->harga ? '+'.rupiah($o->harga) : '') }}</span></label>
@endforeach
</fieldset>
@endif
@endforeach
<div class="ruas"><label for="jumlah">Jumlah</label><input id="jumlah" name="jumlah" type="number" min="1" max="{{ min(20, $menu->stok ?? 20) }}" value="{{ old('jumlah', 1) }}" inputmode="numeric" required></div>
@if (! $menu->kios->bisaDipesan() || ! $menu->bisaDipesan())<p class="pesan salah" style="margin:0">{{ $menu->bisaDipesan() ? $menu->kios->keteranganBuka() : 'Menu ini sedang habis' }}.</p>
@else<button class="tombol emas"><span>Masukkan keranjang</span><span data-hasil></span></button>@endif
</form>
@endsection
