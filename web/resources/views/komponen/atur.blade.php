<form class="atur" method="post" action="{{ route('keranjang.atur') }}" data-jumlah="{{ $jumlah }}" @if ($langsung ?? false) data-langsung @endif>
@csrf
<input type="hidden" name="kunci" value="{{ $kunci }}">
<button class="kurang" name="jumlah" value="{{ max(0, $jumlah - 1) }}" aria-label="Kurangi {{ $nama }}"><span>−</span></button>
<output>{{ $jumlah }}</output>
<button class="tambah" name="jumlah" value="{{ min(20, $jumlah + 1) }}" aria-label="Tambah {{ $nama }}"><span>+</span></button>
</form>
