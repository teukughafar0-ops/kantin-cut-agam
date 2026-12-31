@extends('layout')
@section('judul', $menu->exists ? 'Ubah menu' : 'Tambah menu')
@section('galat-sendiri', '1')
@section('kelas', 'sempit')
@section('isi')
<div class="tumpuk">
<a class="balik" href="{{ route('penjual.menu') }}">@include('komponen.ikon', ['nama' => 'balik']) Semua menu</a>
<h1>{{ $menu->exists ? 'Ubah menu' : 'Tambah menu' }}</h1>
<form class="tumpuk" method="post" enctype="multipart/form-data" action="{{ route('penjual.menu.simpan', $menu->exists ? $menu : null) }}">@csrf
@include('komponen.ruas', ['nama' => 'nama', 'label' => 'Nama menu', 'nilai' => $menu->nama, 'atribut' => 'maxlength="80"'])
<div class="ruas"><label for="kategori">Kategori</label><select id="kategori" name="kategori">@foreach (\App\Models\Menu::KATEGORI as $k => $l)<option value="{{ $k }}" @selected(old('kategori', $menu->kategori) === $k)>{{ $l }}</option>@endforeach</select></div>
@include('komponen.ruas', ['nama' => 'harga', 'label' => 'Harga (rupiah)', 'rupiah' => true, 'nilai' => $menu->harga, 'atribut' => 'placeholder="15.000"'])
@include('komponen.ruas', ['nama' => 'stok', 'label' => 'Stok (kosongkan kalau tidak dibatasi)', 'tipe' => 'number', 'nilai' => $menu->stok, 'wajib' => false, 'atribut' => 'min="0" max="9999" inputmode="numeric"'])
@include('komponen.ruas', ['nama' => 'deskripsi', 'label' => 'Keterangan (boleh kosong)', 'nilai' => $menu->deskripsi, 'wajib' => false, 'atribut' => 'maxlength="150"'])
<div class="ruas"><label for="foto">{{ $menu->foto ? 'Ganti foto (boleh kosong)' : 'Foto (boleh kosong)' }}</label><div class="pratinjau"><img id="lihat-foto" src="{{ $menu->foto ? asset($menu->foto) : 'data:,' }}" alt="Foto {{ $menu->nama ?: 'menu' }}" @if (! $menu->foto) hidden @endif><p class="kecil redup" data-status>{{ $menu->foto ? ($menu->fotoAsli() ? 'Foto yang dipakai sekarang.' : 'Masih gambar contoh. Ganti dengan foto asli.') : 'Belum ada foto.' }}</p></div><input id="foto" type="file" name="foto" data-kecilkan data-pratinjau="#lihat-foto" accept="image/jpeg,image/png,image/webp">@error('foto')<p class="galat">{{ $message }}</p>@enderror</div>
<button class="tombol">Simpan menu</button></form>
@if ($menu->exists)@include('penjual.pilihan')@endif
@if ($menu->exists)<form method="post" action="{{ route('penjual.menu.hapus', $menu) }}" data-tanya="Hapus {{ $menu->nama }}?">@csrf @method('delete')<button class="tombol bahaya">Hapus menu</button></form>@endif
</div>
@endsection
