@php
$nav = match (auth()->user()->peran) {
    'penjual' => [['penjual.beranda', 'Beranda', 'rumah', ['penjual.beranda', 'penjual.promo', 'penjual.ulasan']], ['penjual.pesanan', 'Pesanan', 'nota', 'penjual.pesanan'], ['penjual.menu', 'Menu', 'mangkuk', 'penjual.menu*'], ['penjual.laporan', 'Laporan', 'batang', 'penjual.laporan'], ['penjual.kios', 'Kantin', 'toko', 'penjual.kios']],
    'admin' => [['admin.beranda', 'Beranda', 'rumah', ['admin.beranda', 'admin.ulasan']], ['admin.kios', 'Kantin', 'toko', 'admin.kios*'], ['admin.pengguna', 'Pengguna', 'kelompok', 'admin.pengguna'], ['admin.laporan', 'Laporan', 'batang', 'admin.laporan'], ['admin.akun', 'Akun', 'orang', 'admin.akun']],
    default => [['kantin', 'Menu', 'mangkuk', ['kantin', 'ulasan', 'pilih']], ['keranjang', 'Keranjang', 'keranjang', 'keranjang'], ['pesanan', 'Pesanan', 'nota', 'pesanan*'], ['favorit', 'Favorit', 'hati', 'favorit'], ['akun', 'Akun', 'orang', 'akun']],
};
@endphp
<nav class="nav" aria-label="Menu utama"><div>
<a class="merek" href="{{ auth()->user()->beranda() }}"><img src="{{ asset('img/ikon-192.png') }}" alt="">{{ config('app.name') }}</a>
@foreach ($nav as [$rute, $teks, $ikon, $pola])
<a href="{{ route($rute) }}" @if (request()->routeIs($pola)) aria-current="page" @endif>
@include('komponen.ikon', ['nama' => $ikon])
<span>{{ $teks }}</span>
@if ($rute === 'keranjang')@php($n = \App\Support\Keranjang::jumlahItem())<b data-lencana @if (! $n) hidden @endif>{{ $n }}</b>@endif
@if ($rute === 'penjual.pesanan')@php($perlu = auth()->user()->kios?->pesanan()->with('kios')->perluDitangani()->orderBy('id')->get()->map(fn ($p) => ['id' => $p->id, 'antrean' => $p->antrean()]) ?? collect())<b data-lonceng="{{ route('penjual.cek') }}" data-tuju="{{ route('penjual.pesanan') }}" data-perlu="{{ $perlu->toJson() }}" @if ($perlu->isEmpty()) hidden @endif>{{ $perlu->count() }}</b>@endif
@if ($rute === 'admin.pengguna' && ($n = \App\Models\PermintaanSandi::count()))<b>{{ $n }}</b>@endif
</a>
@endforeach
</div></nav>
