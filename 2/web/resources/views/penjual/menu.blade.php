@extends('layout')
@section('judul', 'Menu')
@section('isi')
<div class="tumpuk lega"><div><div class="baris pisah"><h1>Menu</h1><a class="tombol pendek" href="{{ route('penjual.menu.tambah') }}">Tambah menu</a></div><p class="redup">Kosongkan stok kalau tidak dibatasi. Stok berkurang sendiri setiap ada pesanan.</p></div>
@if ($jumlahMenu && $fotoAsli < $jumlahMenu)<div class="kotak foto-asli" data-foto-asli><h2>Pakai foto asli</h2><p><b data-jumlah>{{ $fotoAsli }}</b> dari {{ $jumlahMenu }} menu sudah memakai foto asli. Tekan Ganti foto pada menu, lalu ambil dari kamera atau galeri.</p><div class="batang"><b data-batang style="width:{{ round($fotoAsli / $jumlahMenu * 100) }}%"></b></div><p class="kecil redup">Supaya hasilnya bagus: foto dekat jendela, dari atas, dan makanan memenuhi layar. Foto dipotong persegi dan diperkecil otomatis.</p></div>@endif
@if ($menu->isEmpty())<div class="kotak kosong"><h3>Menu masih kosong</h3><p>Tambahkan menu pertama supaya mahasiswa bisa memesan.</p></div>@endif
@foreach (\App\Models\Menu::KATEGORI as $kunci => $label)@if ($menu->has($kunci))
<section class="tumpuk" style="gap:.6rem"><h2>{{ $label }}</h2><div class="daftar lebar">
@foreach ($menu[$kunci] as $m)
<div class="menu @if (! $m->bisaDipesan()) habis @endif" style="--k:{{ $m->hex() }}"><div class="ganti-foto">@include('komponen.gambar', ['menu' => $m])
<form method="post" action="{{ route('penjual.menu.foto', $m) }}" enctype="multipart/form-data" data-foto data-asli="{{ $m->fotoAsli() ? 1 : 0 }}">@csrf<label><input type="file" name="foto" accept="image/jpeg,image/png,image/webp" aria-label="Ganti foto {{ $m->nama }}"><span>Ganti foto</span></label><noscript><button>Kirim</button></noscript></form></div>
<div class="isi"><h3>{{ $m->nama }}</h3><p class="harga">{{ rupiah($m->harga) }}</p>@if ($m->punyaPilihan())<p class="kecil redup">{{ $m->grup->pluck('nama')->implode(', ') }}</p>@endif<a class="kecil tebal" style="display:inline-block;padding:.35rem 0" href="{{ route('penjual.menu.ubah', $m) }}">Ubah</a></div>
<div class="urus"><form class="stok" method="post" action="{{ route('penjual.menu.stok', $m) }}">@csrf<label for="stok{{ $m->id }}">Stok</label><input id="stok{{ $m->id }}" type="number" name="stok" min="0" max="9999" inputmode="numeric" value="{{ $m->stok }}" placeholder="∞"><button class="tombol pendek">Simpan</button></form>
<form method="post" action="{{ route('penjual.menu.tersedia', $m) }}">@csrf<button class="tombol lembut pendek" name="jadi" value="{{ $m->tersedia ? 0 : 1 }}">{{ $m->tersedia ? 'Tandai habis' : 'Sediakan lagi' }}</button></form></div></div>
@endforeach
</div></section>@endif
@endforeach
</div>
@endsection
