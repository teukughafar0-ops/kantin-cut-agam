@extends('layout')
@section('judul', ($tampil === 'antrean' && $pesanan->count() ? '('.$pesanan->count().') ' : '').'Pesanan masuk')
@section('isi')
<div class="tumpuk" @if ($tampil === 'antrean') data-antrean="{{ $tanda }}" @endif>
<div class="baris pisah"><h1>Pesanan masuk</h1><form method="post" action="{{ route('penjual.kios.buka') }}">@csrf<button class="tombol lembut pendek" name="jadi" value="{{ $kios->buka ? 0 : 1 }}">{{ $kios->buka ? ($kios->ikut_jadwal ? 'Tutup sementara' : 'Tutup kantin') : 'Buka kantin' }}</button></form></div>
@if (! $kios->sedangBuka())<p class="pesan salah" style="margin:0">{{ $kios->keteranganBuka() }}. Mahasiswa belum bisa memesan.</p>@elseif ($kios->ikut_jadwal)<p class="redup">{{ $kios->keteranganBuka() }}, mengikuti jadwal.</p>@endif
<button type="button" class="bunyi" data-bunyi aria-pressed="true" hidden>@include('komponen.ikon', ['nama' => 'lonceng'])<span></span></button>
<nav class="tab" aria-label="Daftar pesanan">@foreach (['antrean' => 'Antrean', 'riwayat' => 'Selesai', 'pengembalian' => 'Kembalikan uang'.($perluKembali ? ' ('.$perluKembali.')' : '')] as $t => $label)<a href="{{ route('penjual.pesanan', $t === 'antrean' ? [] : ['tampil' => $t]) }}" @if ($tampil === $t) aria-current="page" @endif>{{ $label }}</a>@endforeach</nav>
<div class="kisi">
@forelse ($pesanan as $p)
<article class="kotak tumpuk" style="gap:.75rem">
<div class="baris"><span class="tag @if ($p->status === 'siap') siap @elseif (! $p->masihJalan()) mati @endif">{{ $p->antrean() }}</span>
<div class="isi"><h3>{{ $p->pembeli->nama }}</h3><p class="kecil redup">{{ $p->tanggal->isToday() ? '' : $p->tanggal->translatedFormat('j F').', ' }}{{ $p->created_at->format('H.i') }}@if (in_array($p->status, ['menunggu', 'diproses'], true) && ($mnt = (int) $p->created_at->diffInMinutes()) > 0), <span @if ($mnt > $kios->menit_masak + 10) class="tebal sisa" @endif>sudah {{ $mnt }} menit</span>@endif</p></div>
<span class="lampu {{ ['diproses' => '', 'siap' => 'hijau', 'selesai' => 'abu', 'batal' => 'merah'][$p->status] ?? 'abu' }}">{{ $p->labelStatus() }}</span></div>
<table class="rinci"><tbody>@foreach ($p->item as $i)<tr><td class="tebal">{{ $i->jumlah }} × {{ $i->nama_menu }}@if ($i->opsi)<br><span class="kecil redup">{{ $i->opsi }}</span>@endif</td><td>{{ rupiah($i->subtotal) }}</td></tr>@endforeach
@if ($p->diskon)<tr><td>Promo {{ $p->promo_kode }}</td><td>−{{ rupiah($p->diskon) }}</td></tr>@endif
<tr class="total"><td>{{ $p->labelBayar() }}</td><td>{{ rupiah($p->total) }}</td></tr></tbody></table>
@if ($p->catatan)<p class="catatan">{{ $p->catatan }}</p>@endif
@if ($p->status === 'batal')<p class="kecil redup">{{ $p->alasan_batal }}</p>@endif
@if ($p->pengembalian === 'perlu')@include('penjual.kembalikan')@elseif ($p->pengembalian)<p class="catatan">{{ ['tunai' => 'Dikembalikan tunai', 'transfer' => 'Dikembalikan lewat transfer', 'tidak_masuk' => 'Pembayaran tidak masuk'][$p->cara_pengembalian] }}, {{ $p->dikembalikan_pada->translatedFormat('j F, H.i') }}.@if ($p->catatan_pengembalian) {{ $p->catatan_pengembalian }}@endif</p>@endif
<a href="{{ route('struk', $p) }}">Lihat struk</a>
@if ($p->bukti_bayar)<a href="{{ route('pesanan.bukti', $p) }}" target="_blank">Lihat bukti bayar</a>@endif
@if ($p->masihJalan())
<form method="post" action="{{ route('penjual.ubahStatus', $p) }}" class="tumpuk" style="gap:.5rem">@csrf
@if ($p->status === 'menunggu' && $p->status_bayar === 'diperiksa')
<button class="tombol" name="aksi" value="terima_bayar">Terima pembayaran</button><button class="tombol lembut" name="aksi" value="tolak_bayar">Minta kirim ulang bukti</button>
@elseif ($p->bisaDimasak())<button class="tombol" name="aksi" value="masak">Mulai siapkan</button>
@elseif ($p->status === 'menunggu')<p class="kecil redup">Menunggu pembeli membayar lewat QRIS.{{ $p->otomatis ? ' Pembayaran diperiksa otomatis.' : '' }}</p>
@elseif ($p->status === 'diproses')<button class="tombol" name="aksi" value="siap">Tandai siap diambil</button>
@else<button class="tombol" name="aksi" value="selesai">{{ $p->status_bayar === 'lunas' ? 'Sudah diambil' : 'Sudah dibayar '.rupiah($p->total).' dan diambil' }}</button>@endif
</form>
@if ($p->bisaDitandaiTidakDiambil())<form method="post" action="{{ route('penjual.ubahStatus', $p) }}" data-tanya="Tandai {{ $p->antrean() }} tidak diambil? Ini dicatat pada akun pembeli.">@csrf<button class="tombol bahaya" name="aksi" value="tidak_diambil">Tidak diambil</button></form>@endif
@if ($p->status === 'menunggu')<form method="post" action="{{ route('penjual.ubahStatus', $p) }}" data-tanya="Batalkan pesanan {{ $p->antrean() }}?">@csrf<button class="tombol bahaya" name="aksi" value="batal">Batalkan pesanan</button></form>@endif
@endif
</article>
@empty<div class="kotak kosong"><h3>{{ ['antrean' => 'Belum ada pesanan masuk', 'riwayat' => 'Belum ada pesanan selesai hari ini', 'pengembalian' => 'Tidak ada uang yang perlu dikembalikan'][$tampil] }}</h3>@if ($tampil === 'antrean')<p>Pesanan baru muncul sendiri di sini.</p>@endif</div>
@endforelse
</div>
</div>
@endsection
