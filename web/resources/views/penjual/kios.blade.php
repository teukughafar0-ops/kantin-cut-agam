@extends('layout')
@section('judul', 'Pengaturan kantin')
@section('galat-sendiri', '1')
@section('kelas', 'sempit')
@section('isi')
<div class="tumpuk"><h1>Pengaturan kantin</h1>
<form class="tumpuk" method="post" enctype="multipart/form-data" action="{{ route('penjual.kios.simpan') }}">@csrf
@include('komponen.ruas', ['nama' => 'nama', 'label' => 'Nama kantin', 'nilai' => $kios->nama, 'atribut' => 'maxlength="60"'])
@include('komponen.ruas', ['nama' => 'deskripsi', 'label' => 'Keterangan', 'nilai' => $kios->deskripsi, 'wajib' => false, 'atribut' => 'maxlength="150"'])
@include('komponen.ruas', ['nama' => 'lokasi', 'label' => 'Lokasi', 'nilai' => $kios->lokasi, 'wajib' => false, 'atribut' => 'maxlength="80"'])
@include('komponen.ruas', ['nama' => 'menit_masak', 'label' => 'Rata-rata lama menyiapkan (menit)', 'tipe' => 'number', 'nilai' => $kios->menit_masak, 'atribut' => 'min="1" max="120" inputmode="numeric"'])
<div class="ruas"><label for="qris">Gambar QRIS (maksimal 2 MB)</label>@if ($kios->qris)<img id="lihat-qris" class="qris" style="max-width:10rem;margin:0 0 .75rem" src="{{ asset($kios->qris) }}" alt="QRIS yang dipakai sekarang">@endif<input id="qris" type="file" name="qris" @if ($kios->qris) data-pratinjau="#lihat-qris" @endif accept="image/jpeg,image/png,image/webp">@error('qris')<p class="galat">{{ $message }}</p>@enderror</div>
<button class="tombol">Simpan pengaturan</button></form>
<form id="jadwal" class="kotak tumpuk" method="post" action="{{ route('penjual.kios.jadwal') }}">@csrf
<div><h2>Jam buka</h2><p class="redup">Sekarang: {{ $kios->keteranganBuka() }}.</p></div>
@if ($errors->hasAny(['jadwal', 'hari.*']))<p class="pesan salah" style="margin:0">{{ $errors->first() }}</p>@endif
<label class="centang"><input type="checkbox" name="ikut_jadwal" value="1" @checked(old('_token') ? old('ikut_jadwal') : $kios->ikut_jadwal)> Buka dan tutup otomatis mengikuti jadwal ini</label>
@foreach (\App\Models\KiosJadwal::HARI as $no => $hari)
@php($j = $kios->jadwal->firstWhere('hari', $no))
<div class="jam"><label class="centang"><input type="checkbox" name="hari[{{ $no }}][aktif]" value="1" @checked(old('_token') ? old("hari.$no.aktif") : $j)> {{ $hari }}</label>
<input type="time" name="hari[{{ $no }}][buka]" value="{{ old("hari.$no.buka", $j ? substr($j->buka, 0, 5) : '07:00') }}" aria-label="Jam buka {{ $hari }}"><span>sampai</span><input type="time" name="hari[{{ $no }}][tutup]" value="{{ old("hari.$no.tutup", $j ? substr($j->tutup, 0, 5) : '16:00') }}" aria-label="Jam tutup {{ $hari }}"></div>
@endforeach
<button class="tombol">Simpan jam buka</button></form>
<a class="tombol lembut" href="{{ route('sandi') }}">Ganti kata sandi</a>
<form method="post" action="{{ route('keluar') }}">@csrf<button class="tombol lembut">Keluar</button></form></div>
@endsection
