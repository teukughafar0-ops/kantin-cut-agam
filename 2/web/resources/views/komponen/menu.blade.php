@php($bisa = $m->bisaDipesan() && $m->kios->sedangBuka())
<div id="menu-{{ $m->id }}" class="menu @if (! $bisa) habis @endif" style="--k:{{ $m->hex() }}" data-nama="{{ mb_strtolower($m->nama) }}">@if ($m->foto)<button type="button" class="buka-foto" data-foto-besar="{{ asset($m->foto) }}" data-judul="{{ $m->nama }}" data-isi="{{ $m->deskripsi }}" data-harga="{{ rupiah($m->harga) }}" aria-label="Lihat foto {{ $m->nama }}">@include('komponen.gambar', ['menu' => $m])</button>@else @include('komponen.gambar', ['menu' => $m])@endif
<div class="isi"><h3>{{ $m->nama }}</h3>@if ($m->deskripsi)<p class="kecil redup ket">{{ $m->deskripsi }}</p>@endif
<p class="harga">{{ rupiah($m->harga) }}@if ($m->stok !== null && $m->stok > 0 && $m->stok <= 5)<span class="kecil sisa">Tinggal {{ $m->stok }}</span>@elseif (in_array($m->id, $andalan ?? [], true))<span class="lampu">Terlaris</span>@endif</p></div>
<div class="aksi">@include('komponen.hati', ['ada' => in_array($m->id, $favorit, true)])
@if (! $m->kios->sedangBuka())<span class="lampu abu">Tutup</span>@else @include('komponen.pesan-menu')
@endif</div></div>
