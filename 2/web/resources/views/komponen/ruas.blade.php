<div class="ruas">
@php($isi = old($nama, $nilai ?? ''))
<label for="{{ $nama }}">{{ $label }}</label>
<input id="{{ $nama }}" name="{{ $nama }}" type="{{ $tipe ?? 'text' }}" @if (($tipe ?? '') !== 'password') value="{{ ($rupiah ?? false) && ctype_digit((string) $isi) ? number_format((int) $isi, 0, ',', '.') : $isi }}" @endif @if ($wajib ?? true) required @endif @if ($rupiah ?? false) data-rupiah inputmode="numeric" autocomplete="off" @endif {!! $atribut ?? '' !!}>
@error($nama)<p class="galat">{{ $message }}</p>@enderror
</div>
