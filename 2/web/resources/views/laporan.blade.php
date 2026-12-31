@extends('layout')
@section('judul', 'Laporan penjualan')
@section('isi')
@php($puncak = max(1, $grafik->max('omzet')))
@php($param = ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()])
@php($rute = $kios ? 'penjual.laporan' : 'admin.laporan')
<div class="tumpuk lega">
<div><h1>Laporan penjualan</h1><p class="redup">{{ $dari->translatedFormat('j F Y') }} sampai {{ $sampai->translatedFormat('j F Y') }}</p></div>
<form class="tumpuk jangan-cetak" style="gap:.625rem;max-width:32rem"><div class="saring">
<div class="ruas"><label for="dari">Dari</label><input id="dari" type="date" name="dari" value="{{ $param['dari'] }}"></div>
<div class="ruas"><label for="sampai">Sampai</label><input id="sampai" type="date" name="sampai" value="{{ $param['sampai'] }}"></div></div>
<button class="tombol lembut">Tampilkan</button></form>
<div class="dua">
<section class="kotak tumpuk"><div><p>Penjualan</p><p class="angka omzet">{{ rupiah($ringkas->omzet) }}</p><p class="redup">dari {{ $ringkas->pesanan }} pesanan selesai</p></div>
<div><div class="grafik" role="img" aria-label="Penjualan per hari, tertinggi {{ rupiah($grafik->max('omzet')) }}">@foreach ($grafik as $g)<i @class(['puncak' => $g['omzet'] === $puncak]) style="height:{{ round($g['omzet'] / $puncak * 100, 1) }}%" title="{{ $g['tanggal']->translatedFormat('j F') }}: {{ rupiah($g['omzet']) }}"></i>@endforeach</div>
<div class="sumbu"><span>{{ $dari->translatedFormat('j M') }}</span><span>Tertinggi {{ rupiah($grafik->max('omzet')) }}</span><span>{{ $sampai->translatedFormat('j M') }}</span></div></div>
<table class="rinci"><tbody><tr><td>Tunai</td><td>{{ rupiah($metode['tunai'] ?? 0) }}</td></tr><tr><td>QRIS</td><td>{{ rupiah($metode['qris'] ?? 0) }}</td></tr>@if ($ringkas->diskon)<tr><td>Potongan promo</td><td>{{ rupiah($ringkas->diskon) }}</td></tr>@endif
@if ($perluKembali->jumlah)<tr><td>Belum dikembalikan ({{ $perluKembali->jumlah }} pesanan)</td><td>{{ rupiah($perluKembali->nilai) }}</td></tr>@endif
@if ($tidakDiambil->jumlah)<tr><td>Tidak diambil ({{ $tidakDiambil->jumlah }} pesanan)</td><td>{{ rupiah($tidakDiambil->nilai) }}</td></tr>@endif</tbody></table></section>
<div class="tumpuk">
@if ($jam->isNotEmpty())<section class="kotak"><h2>Jam ramai</h2>@php($puncakJam = $jam->max())@foreach (range($jam->keys()->min(), $jam->keys()->max()) as $h)<div class="batang"><span>{{ sprintf('%02d.00', $h) }}</span><i><b class="@if (($jam[$h] ?? 0) === $puncakJam) puncak @endif" style="width:{{ round(($jam[$h] ?? 0) / $puncakJam * 100) }}%"></b></i><span>{{ $jam[$h] ?? 0 }}</span></div>@endforeach</section>@endif
<section class="kotak"><h2>Menu terlaris</h2>@if ($terlaris->isEmpty())<p class="redup">Belum ada penjualan pada tanggal ini.</p>@else<table class="rinci"><thead><tr><th>Menu</th><th>Terjual</th></tr></thead><tbody>@foreach ($terlaris as $t)<tr><td>{{ $t->nama_menu }}</td><td>{{ $t->terjual }}</td></tr>@endforeach</tbody></table>@endif</section>
</div>
</div>
<div class="saring jangan-cetak" style="max-width:32rem"><a class="tombol" href="{{ route($rute.'.unduh', $param) }}">Unduh Excel (CSV)</a><button class="tombol lembut" type="button" onclick="print()">Cetak</button></div>
</div>
@endsection
