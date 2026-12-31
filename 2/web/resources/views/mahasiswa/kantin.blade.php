@extends('layout')
@section('judul', 'Menu')
@section('kelas', 'berbilah')
@section('isi')
<header class="sampul songket ringkas">
<h1>Mau makan apa, {{ strtok(auth()->user()->nama, ' ') }}?</h1>
@if ($kios)<div class="cari">@include('komponen.ikon', ['nama' => 'cari'])<input type="search" data-saring value="{{ $cari }}" placeholder="Cari menu, misalnya mi ayam" aria-label="Cari menu"></div>
<div class="info-kantin"><a href="{{ route('ulasan', $kios) }}" aria-label="Lihat {{ $kios->jumlah_ulasan }} ulasan">@include('komponen.nilai', ['rating' => $kios->rating, 'jumlah' => $kios->jumlah_ulasan])</a><span>± {{ $kios->estimasi() }} menit</span><span>{{ $kios->antrean }} antrean</span><span class="tebal">{{ $kios->sedangBuka() ? 'Buka' : 'Tutup' }}</span></div>@endif
</header>
<div class="tumpuk" style="margin-top:1rem">
@if (! $kios)<div class="kotak kosong"><h3>Kantin belum siap</h3><p>Admin belum mengisi data kantin. Coba lagi nanti.</p></div>
@else
@if (! $kios->sedangBuka())<p class="pesan salah" style="margin:0">{{ $kios->keteranganBuka() }}. Kamu bisa melihat menu, tetapi belum bisa memesan.</p>@endif
@if ($berjalan->isNotEmpty() || $promo->isNotEmpty())<div class="tumpuk" data-beranda>
@if ($berjalan->isNotEmpty())<div class="kisi">
@foreach ($berjalan as $p)
<a class="kotak baris" style="color:inherit;text-decoration:none" href="{{ route('pesanan.detail', $p) }}"><span class="tag @if ($p->status === 'siap') siap @endif">{{ $p->antrean() }}</span><span class="isi"><span class="tebal">{{ $p->labelStatus() }}</span><br><span class="kecil redup">{{ $p->item->pluck('nama_menu')->implode(', ') }}</span></span>@if ($j = $p->perkiraanSiap())<span class="kecil tebal">± {{ $j->format('H.i') }}</span>@endif</a>
@endforeach
</div>@endif
@if ($promo->isNotEmpty())<section aria-label="Promo" class="geser">
@foreach ($promo as $p)<div class="promo songket" style="--k:#6F1526"><span class="kupon">{{ $p->kode }}</span><span><strong>{{ $p->judul() }}</strong><span class="kecil">{{ $p->syarat() }}</span></span></div>
@endforeach
</section>@endif
</div>@endif
@if ($menu->isNotEmpty())<nav class="kategori" aria-label="Kategori"><div>
@foreach (\App\Models\Menu::KATEGORI as $k => $label)@if ($menu->has($k))<a href="#{{ $k }}">@include('komponen.ikon', ['nama' => $k]){{ $label }}</a>@endif
@endforeach
</div></nav>@endif
@foreach (\App\Models\Menu::KATEGORI as $kunci => $label)
@if ($menu->has($kunci))
<section id="{{ $kunci }}" class="tumpuk bagian" style="gap:.6rem"><h2>{{ $label }}</h2><div class="daftar lebar">
@foreach ($menu[$kunci] as $m)@include('komponen.menu')
@endforeach
</div></section>
@endif
@endforeach
<div class="kotak kosong" data-tidak-ada hidden><h3>Menu tidak ditemukan</h3><p style="margin-bottom:0">Coba kata yang lebih pendek, misalnya “ayam”.</p></div>
@if ($menu->isEmpty())<div class="kotak kosong"><h3>Menu belum diisi</h3><p>Penjual belum menambahkan menu.</p></div>@endif
@endif
</div>
<div class="bilah" @if (! ($kelompok->jumlah ?? 0)) hidden @endif><a class="tombol emas" href="{{ route('keranjang') }}"><span data-item>{{ $kelompok->jumlah ?? 0 }} item</span><span>Lihat keranjang</span><span data-total>{{ rupiah($kelompok->total ?? 0) }}</span></a></div>
<dialog class="foto-besar" data-dialog-foto aria-labelledby="judul-foto"><img src="data:," alt=""><div><h2 id="judul-foto"></h2><p class="redup"></p><p class="harga"></p><button type="button" class="tombol lembut">Tutup</button></div></dialog>
@endsection
