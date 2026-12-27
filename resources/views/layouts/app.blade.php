<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Galeria' }} · Pameran &amp; Lelang Seni</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;0,800;1,400;1,500;1,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
<div class="bg-[#4e111b] px-4 py-2 text-center text-[10px] font-medium tracking-[.08em] text-[#f6dfc2] sm:text-xs">Pameran karya pilihan · Lelang seni terpercaya · Setiap karya memiliki ceritanya sendiri</div>

@php
    // Penanda menu aktif: menu yang sedang dibuka berwarna merah.
    $on = fn (string ...$names) => request()->routeIs(...$names);
    $menuAktif = 'rounded-full bg-wine px-4 py-2 text-white shadow-sm';
    $menuBiasa = 'rounded-full px-3 py-2 text-ink transition hover:bg-sand hover:text-wine';
@endphp

<header class="site-header sticky top-0 z-40 border-b border-[#e8d7ca]">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="Galeria Beranda">
            <span class="flex h-11 w-10 items-center justify-center text-wine">
                <svg width="38" height="42" viewBox="0 0 38 42" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 38V18a14 14 0 0 1 28 0v20H5Z"/><path d="M11 38V19a8 8 0 0 1 16 0v19"/><path d="M2 38h34"/><path d="m19 13 2.4 4.8-2.4 2.1-2.4-2.1L19 13Z" fill="#bd9252" stroke="#bd9252"/></svg>
            </span>
            <span><span class="block font-display text-[25px] font-bold leading-none tracking-tight text-[#321d1b]">Galeria</span><span class="mt-1 block text-[8px] font-semibold tracking-[.22em] text-muted">PAMERAN &amp; LELANG SENI</span></span>
        </a>
        <nav class="order-3 flex w-full flex-wrap items-center justify-center gap-x-5 gap-y-2 border-t border-line/70 pt-3 text-xs font-semibold sm:order-none sm:w-auto sm:flex-1 sm:border-0 sm:pt-0 sm:text-sm" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="{{ $on('home') ? $menuAktif : $menuBiasa }}" @if ($on('home')) aria-current="page" @endif>Beranda</a>
            <a href="{{ route('catalog') }}" class="{{ $on('catalog', 'lots.*', 'sessions.*') ? $menuAktif : $menuBiasa }}" @if ($on('catalog', 'lots.*', 'sessions.*')) aria-current="page" @endif>Katalog</a>
            @auth
                @if (auth()->user()->hasRole('artist'))<a href="{{ route('artist.artworks.index') }}" class="{{ $on('artist.*') ? $menuAktif : $menuBiasa }}" @if ($on('artist.*')) aria-current="page" @endif>Karya saya</a>@endif
                @if (auth()->user()->hasRole('curator'))
                    <a href="{{ route('curator.queue') }}" class="{{ $on('curator.queue', 'curator.decide') ? $menuAktif : $menuBiasa }}" @if ($on('curator.queue', 'curator.decide')) aria-current="page" @endif>Kurasi</a>
                    <a href="{{ route('curator.sessions') }}" class="{{ $on('curator.sessions*') ? $menuAktif : $menuBiasa }}" @if ($on('curator.sessions*')) aria-current="page" @endif>Sesi lelang</a>
                @endif
                @if (auth()->user()->hasRole('admin'))<a href="{{ route('admin.dashboard') }}" class="{{ $on('admin.*') ? $menuAktif : $menuBiasa }}" @if ($on('admin.*')) aria-current="page" @endif>Admin</a>@endif
                <a href="{{ route('orders.index') }}" class="{{ $on('orders.*', 'gateway.*') ? $menuAktif : $menuBiasa }}" @if ($on('orders.*', 'gateway.*')) aria-current="page" @endif>Pesanan</a>
            @endauth
        </nav>
        <div class="flex shrink-0 items-center gap-2 text-xs sm:gap-3 sm:text-sm">
            @auth
                <span class="hidden max-w-36 truncate text-right text-xs text-muted md:block">{{ auth()->user()->name }}<span class="block">{{ auth()->user()->roleLabel() }}</span></span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline px-4 py-2">Keluar</button></form>
            @else
                <a href="{{ route('login') }}" class="btn px-5 py-2.5">Masuk</a>
            @endauth
        </div>
    </div>
</header>

<main>
    <div class="mx-auto max-w-7xl px-4 pt-3 sm:px-6 lg:px-8">
        @if (session('status'))<div class="rounded-xl border border-[#b8cbbd] bg-[#eaf3eb] px-4 py-3 text-sm text-[#294a34] shadow-sm" role="status">{{ session('status') }}</div>@endif
        @if (session('error'))<div class="rounded-xl border border-[#e7c1c4] bg-[#fff0f0] px-4 py-3 text-sm text-wine shadow-sm" role="alert">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="rounded-xl border border-[#e7c1c4] bg-[#fff0f0] px-4 py-3 text-sm text-wine shadow-sm" role="alert">{{ $errors->first() }}</div>@endif
    </div>
    @yield('content')
</main>

<footer class="footer-galeria relative mt-16 overflow-hidden text-[#f9eee4]">
    <div class="absolute -left-12 -top-20 h-48 w-48 rounded-full border border-[#d7ad72]/20"></div>
    <div class="absolute -right-12 -bottom-24 h-64 w-64 rounded-full border border-[#d7ad72]/20"></div>
    <div class="relative mx-auto grid max-w-7xl gap-8 px-5 py-9 sm:px-6 md:grid-cols-[1.1fr_1.3fr_1fr] md:items-center lg:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <svg width="38" height="42" viewBox="0 0 38 42" fill="none" stroke="#e6c18c" stroke-width="2"><path d="M5 38V18a14 14 0 0 1 28 0v20H5Z"/><path d="M11 38V19a8 8 0 0 1 16 0v19"/><path d="M2 38h34"/></svg>
            <span><b class="block font-display text-2xl">Galeria</b><small class="text-[9px] tracking-[.2em] text-[#e5c7a7]">PAMERAN &amp; LELANG SENI</small></span>
        </a>
        <p class="font-display text-lg italic text-[#e9c99e] md:text-center">“Seni adalah jendela untuk melihat dunia dengan cara yang berbeda.”</p>
        <div class="text-sm md:text-right"><div class="flex flex-wrap gap-x-4 gap-y-2 md:justify-end"><a href="{{ route('home') }}" class="hover:text-[#e9c99e]">Beranda</a><a href="{{ route('catalog') }}" class="hover:text-[#e9c99e]">Katalog</a><a href="{{ route('login') }}" class="hover:text-[#e9c99e]">Masuk</a></div><p class="mt-3 text-[11px] text-[#d8b9ad]">© {{ date('Y') }} Galeria. Pameran &amp; Lelang Seni.</p></div>
    </div>
    <div class="h-1 bg-gradient-to-r from-[#a36b3d] via-[#e3c18d] to-[#a36b3d]"></div>
</footer>
    @include('partials.asisten')
</body>
</html>