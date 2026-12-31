@if ($menu->foto)<img class="gambar" src="{{ asset($menu->foto) }}" alt="" loading="lazy">@else<span class="gambar">@include('komponen.ikon', ['nama' => $menu->kategori])</span>@endif
