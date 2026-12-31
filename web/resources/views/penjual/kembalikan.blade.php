<form method="post" action="{{ route('penjual.kembalikan', $p) }}" class="tumpuk" style="gap:.75rem" data-tanya="Catat pengembalian {{ rupiah($p->total) }} untuk {{ $p->antrean() }}? Ini tidak bisa diubah lagi.">@csrf
<p class="tebal">{{ $p->status_bayar === 'lunas' ? 'Kembalikan '.rupiah($p->total).' ke '.$p->pembeli->nama : 'Periksa dulu apakah '.rupiah($p->total).' benar masuk' }}</p>
<div class="ruas"><label for="cara{{ $p->id }}">Cara pengembalian</label><select id="cara{{ $p->id }}" name="cara"><option value="tunai">Tunai</option><option value="transfer">Transfer</option>@if ($p->status_bayar !== 'lunas')<option value="tidak_masuk">Pembayaran tidak masuk</option>@endif</select></div>
<div class="ruas"><label for="cat{{ $p->id }}">Catatan (boleh kosong)</label><input id="cat{{ $p->id }}" name="catatan" maxlength="150"></div>
<button class="tombol">Catat sudah selesai</button></form>
