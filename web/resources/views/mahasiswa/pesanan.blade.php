@extends('layout')
@section('judul', 'Pesanan')
@section('isi')
<div class="tumpuk"><h1>Pesanan saya</h1>
@if ($pesanan->isEmpty())<div class="kotak kosong"><h3>Belum ada pesanan</h3><p>Nomor antreanmu akan muncul di sini.</p><a class="tombol" href="{{ route('kantin') }}">Lihat menu</a></div>
@else<div class="daftar lebar">
@foreach ($pesanan as $p)
<div class="riwayat"><a class="menu" style="color:inherit;text-decoration:none" href="{{ route('pesanan.detail', $p) }}">
<span class="tag @if ($p->status === 'siap') siap @elseif (! $p->masihJalan()) mati @endif">{{ $p->antrean() }}</span>
<span class="isi"><span class="tebal">{{ $p->item->map(fn ($i) => $i->jumlah.' '.$i->nama_menu)->implode(', ') }}</span><br><span class="kecil redup">{{ $p->tanggal->translatedFormat('j F Y') }}</span></span>
<span class="kanan"><span class="harga">{{ rupiah($p->total) }}</span><span class="kecil">{{ $p->labelStatus() }}</span>@if ($p->bisaDiulas())<span class="lampu">Beri nilai</span>@elseif ($p->ulasan)@include('komponen.bintang', ['n' => $p->ulasan->bintang])@endif</span></a>
@if ($p->status === 'selesai')<form method="post" action="{{ route('pesanan.ulang', $p) }}">@csrf<button class="tombol lembut pendek">Pesan lagi</button></form>@endif</div>
@endforeach
</div>
@if ($pesanan->hasPages())<div class="baris pisah">@if ($pesanan->previousPageUrl())<a href="{{ $pesanan->previousPageUrl() }}">Lebih baru</a>@else<span></span>@endif @if ($pesanan->nextPageUrl())<a href="{{ $pesanan->nextPageUrl() }}">Lebih lama</a>@endif</div>@endif
@endif</div>
@endsection
