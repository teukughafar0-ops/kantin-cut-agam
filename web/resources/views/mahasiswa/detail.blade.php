@extends('layout')
@section('judul', 'Antrean '.$pesanan->antrean())
@section('kelas', 'sempit')
@section('isi')
@php($depan = $pesanan->antreanDiDepan())
<div class="tumpuk" @if ($pesanan->masihJalan() || $pesanan->pengembalian === 'perlu') data-pantau="{{ route('pesanan.cek', $pesanan) }}" data-tanda="{{ $tanda }}" @endif>
<a class="balik" href="{{ route('pesanan') }}">@include('komponen.ikon', ['nama' => 'balik']) Pesanan saya</a>
<div class="papan songket @if ($pesanan->status === 'siap') siap @elseif (! $pesanan->masihJalan()) mati @endif">
<p class="tebal">Nomor antreanmu</p>
<p class="angka">{{ $pesanan->antrean() }}</p>
<p class="tebal">@switch($pesanan->status)
@case('menunggu'){{ $pesanan->metode === 'qris' && $pesanan->status_bayar === 'belum' ? 'Bayar dulu supaya pesanan disiapkan' : ($depan ? $depan.' pesanan di depanmu' : 'Giliranmu berikutnya') }}@break
@case('diproses')Pesananmu sedang disiapkan @break
@case('siap')Siap! Ambil di kantin sekarang @break
@case('selesai')Sudah diambil @break
@default{{ $pesanan->alasan_batal ?: 'Pesanan dibatalkan' }}
@endswitch</p>
@if ($j = $pesanan->perkiraanSiap())<p>Perkiraan siap pukul {{ $j->format('H.i') }}</p>@endif
</div>
@if ($pesanan->status !== 'batal')
@php($urut = array_search($pesanan->status, ['menunggu', 'diproses', 'siap', 'selesai']))
<ol class="tahap">@foreach (['Menunggu', 'Disiapkan', 'Siap diambil', 'Selesai'] as $i => $t)<li class="@if ($i <= $urut) lewat @endif @if ($i === $urut) kini @endif">{{ $t }}</li>@endforeach</ol>
@endif
@if ($pesanan->pengembalian)<p class="pesan info" style="margin:0">{{ $pesanan->labelPengembalian() }}@if ($pesanan->catatan_pengembalian) Catatan penjual: {{ $pesanan->catatan_pengembalian }}@endif</p>@endif
@if ($pesanan->otomatis && $pesanan->status === 'menunggu' && $pesanan->status_bayar === 'belum')
<div class="kotak tumpuk"><h2>Bayar {{ rupiah($pesanan->total) }}</h2>
@if ($pesanan->midtrans_qr)<img class="qris" src="{{ $pesanan->midtrans_qr }}" alt="Kode QRIS pesanan {{ $pesanan->antrean() }}"><p>Pindai dari aplikasi bank atau dompet digital. Halaman ini berubah sendiri setelah pembayaran masuk.</p>
@else<p>Kode QRIS sedang dibuat. Tunggu beberapa detik.</p>@endif</div>
@elseif ($pesanan->status === 'menunggu' && $pesanan->metode === 'qris' && $pesanan->status_bayar === 'belum')
<form class="kotak tumpuk" method="post" enctype="multipart/form-data" action="{{ route('pesanan.kirimBukti', $pesanan) }}" data-sekali>@csrf
<h2>Bayar {{ rupiah($pesanan->total) }}</h2>
@if ($pesanan->alasan_batal)<p class="pesan salah" style="margin:0">{{ $pesanan->alasan_batal }}</p>@endif
<img class="qris" src="{{ asset($pesanan->kios->qris) }}" alt="Kode QRIS {{ $pesanan->kios->nama }}">
<p>Pindai kode ini dari aplikasi bank atau dompet digital, lalu kirim tangkapan layar buktinya.</p>
<div class="ruas"><label for="bukti">Bukti bayar</label><input id="bukti" type="file" name="bukti" accept="image/jpeg,image/png,image/webp" data-ringankan required></div>
<button class="tombol">Kirim bukti bayar</button></form>
@endif
@if ($pesanan->bisaDiulas())
<form class="kotak tumpuk" method="post" action="{{ route('pesanan.ulas', $pesanan) }}" data-sekali>@csrf<h2>Bagaimana pesananmu?</h2>
<fieldset class="beri-bintang"><legend class="hanya-baca">Penilaian</legend>@for ($i = 5; $i >= 1; $i--)<input type="radio" id="bintang{{ $i }}" name="bintang" value="{{ $i }}" required><label for="bintang{{ $i }}" aria-label="{{ $i }} bintang"><svg viewBox="0 0 24 24"><path d="m12 2.5 2.9 6.2 6.8.8-5 4.7 1.3 6.7L12 17.5l-6 3.4 1.3-6.7-5-4.7 6.8-.8z"/></svg></label>@endfor</fieldset>
<div class="ruas"><label for="komentar">Ceritakan sedikit (boleh kosong)</label><textarea id="komentar" name="komentar" rows="3" maxlength="300"></textarea></div><button class="tombol emas">Kirim penilaian</button></form>
@elseif ($pesanan->ulasan)<div class="kotak tumpuk" style="gap:.5rem"><h2>Penilaianmu</h2>@include('komponen.bintang', ['n' => $pesanan->ulasan->bintang])@if ($pesanan->ulasan->komentar)<p>{{ $pesanan->ulasan->komentar }}</p>@endif @if ($pesanan->ulasan->balasan)<p class="balasan"><b>Balasan penjual</b><br>{{ $pesanan->ulasan->balasan }}</p>@endif</div>
@endif
<div class="kotak"><h2 style="margin-bottom:.5rem">Rincian</h2>@include('komponen.rincian')
@if ($pesanan->catatan)<p class="kecil" style="margin-top:.35rem">Catatan: {{ $pesanan->catatan }}</p>@endif
@if ($pesanan->bukti_bayar)<p class="kecil" style="margin-top:.35rem"><a href="{{ route('pesanan.bukti', $pesanan) }}" target="_blank">Lihat bukti bayar</a></p>@endif</div>
<div class="kotak"><h2 style="margin-bottom:.75rem">Perjalanan pesanan</h2><ol class="linimasa">@foreach ($pesanan->linimasa() as $t)<li class="@if ($t['jam']) sudah @endif"><span>{{ $t['nama'] }}</span><time>{{ $t['jam'] ?? '' }}</time></li>@endforeach</ol><p class="kecil redup" style="margin-top:.5rem">{{ $pesanan->created_at->translatedFormat('l, j F Y') }}</p></div>
<div class="saring"><a class="tombol lembut" href="{{ route('struk', $pesanan) }}">Lihat struk</a>@if (! $pesanan->masihJalan())<form method="post" action="{{ route('pesanan.ulang', $pesanan) }}">@csrf<button class="tombol lembut">Pesan lagi</button></form>@endif</div>
@if ($pesanan->bisaDibatalkanPembeli())<form method="post" action="{{ route('pesanan.batal', $pesanan) }}" data-tanya="Batalkan pesanan ini?">@csrf<button class="tombol bahaya">Batalkan pesanan</button></form>@endif
</div>
@endsection
