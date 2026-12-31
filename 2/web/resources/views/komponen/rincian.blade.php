<table class="rinci"><tbody>
@foreach ($pesanan->item as $i)<tr><td>{{ $i->jumlah }} × {{ $i->nama_menu }}@if ($i->opsi)<br><span class="kecil redup">{{ $i->opsi }}</span>@endif</td><td>{{ rupiah($i->subtotal) }}</td></tr>@endforeach
@if ($pesanan->diskon)<tr class="total ringan"><td>Subtotal</td><td>{{ rupiah($pesanan->subtotal) }}</td></tr><tr><td>Promo {{ $pesanan->promo_kode }}</td><td>−{{ rupiah($pesanan->diskon) }}</td></tr>@endif
<tr class="total"><td>Total</td><td>{{ rupiah($pesanan->total) }}</td></tr></tbody></table>
<p class="kecil redup" style="margin-top:.5rem">{{ $pesanan->labelBayar() }}.</p>
