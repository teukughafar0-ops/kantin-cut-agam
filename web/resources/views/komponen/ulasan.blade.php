<div class="baris pisah"><div><h3>{{ $u->namaSingkat() }}</h3><p class="kecil redup">{{ $u->created_at->translatedFormat('j F Y') }}</p></div>@include('komponen.bintang', ['n' => $u->bintang])</div>
@if ($u->komentar)<p>{{ $u->komentar }}</p>@endif
@if ($u->balasan)<p class="balasan"><b>Balasan penjual</b><br>{{ $u->balasan }}</p>@endif
