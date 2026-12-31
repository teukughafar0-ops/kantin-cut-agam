<section id="pilihan" class="tumpuk" style="margin-top:1.5rem">
<div><h2>Pilihan untuk pembeli</h2><p class="redup">Contoh: level pedas, ukuran, atau tambahan keju.</p></div>
@foreach ($menu->grup as $g)
<div class="kotak tumpuk" style="gap:.75rem">
<div class="baris pisah"><div><h3>{{ $g->nama }}</h3><p class="kecil redup">{{ $g->jenis === 'satu' ? 'Pembeli wajib memilih satu' : 'Pembeli boleh memilih beberapa' }}</p></div>
<form method="post" action="{{ route('penjual.grup.hapus', $g) }}" data-tanya="Hapus {{ $g->nama }} dan semua pilihannya?">@csrf @method('delete')<button class="tombol bahaya pendek">Hapus</button></form></div>
@foreach ($g->pilihan as $o)
<div class="baris opsi-baris"><span class="isi @if (! $o->tersedia) redup @endif">{{ $o->nama }}@if ($o->harga) <span class="harga">+{{ rupiah($o->harga) }}</span>@endif</span>
<form method="post" action="{{ route('penjual.pilihan.tersedia', $o) }}">@csrf<button class="tombol lembut pendek" name="jadi" value="{{ $o->tersedia ? 0 : 1 }}">{{ $o->tersedia ? 'Tandai habis' : 'Sediakan' }}</button></form>
<form method="post" action="{{ route('penjual.pilihan.hapus', $o) }}">@csrf @method('delete')<button class="tombol bahaya pendek" aria-label="Hapus {{ $o->nama }}">Hapus</button></form></div>
@endforeach
@if ($g->pilihan->isEmpty())<p class="kecil redup">Belum ada pilihan, jadi kelompok ini belum tampil ke pembeli.</p>@endif
<form class="opsi-tambah" method="post" action="{{ route('penjual.pilihan.tambah', $g) }}">@csrf
<div class="ruas"><label for="np{{ $g->id }}">Pilihan baru</label><input id="np{{ $g->id }}" name="nama_pilihan" maxlength="40" required></div>
<div class="ruas"><label for="hp{{ $g->id }}">Tambahan harga</label><input id="hp{{ $g->id }}" name="harga_pilihan" data-rupiah inputmode="numeric" autocomplete="off" placeholder="0"></div>
<button class="tombol pendek">Tambah</button></form>
</div>
@endforeach
<form class="kotak tumpuk" method="post" action="{{ route('penjual.grup.tambah', $menu) }}">@csrf
<h3>Buat kelompok pilihan</h3>
@if ($errors->hasAny(['nama_grup', 'jenis', 'nama_pilihan', 'harga_pilihan']))<p class="pesan salah" style="margin:0">{{ $errors->first() }}</p>@endif
<div class="ruas"><label for="nama_grup">Nama kelompok</label><input id="nama_grup" name="nama_grup" maxlength="40" placeholder="Level pedas" required></div>
<fieldset class="pilihan"><legend>Cara memilih</legend>
<label><input type="radio" name="jenis" value="satu" checked><span class="tebal">Wajib satu</span><br><span class="kecil">Misalnya level pedas</span></label>
<label><input type="radio" name="jenis" value="banyak"><span class="tebal">Boleh beberapa</span><br><span class="kecil">Misalnya tambahan</span></label></fieldset>
<button class="tombol lembut">Buat kelompok</button></form>
</section>
