<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#072A20">
<title>@yield('judul') | {{ config('app.name') }}</title>
<link rel="manifest" href="{{ asset('manifest.json') }}">
<link rel="icon" href="{{ asset('img/ikon-192.png') }}">
<link rel="apple-touch-icon" href="{{ asset('img/ikon-192.png') }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<main class="layar @yield('kelas')">
@if (session('info'))<p class="pesan info" role="status">{{ session('info') }}</p>@endif
@if ($errors->any() && ! View::hasSection('galat-sendiri'))<p class="pesan salah" role="alert">{{ $errors->first() }}</p>@endif
@yield('isi')
</main>
@auth @include('komponen.nav') @endauth
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</body>
</html>
