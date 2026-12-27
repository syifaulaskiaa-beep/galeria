@extends('layouts.app')
@section('content')
<section class="hero-gallery relative isolate overflow-hidden text-white">
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[#2b1110]/25 via-transparent to-[#2b1110]/10"></div>
    <div class="mx-auto grid max-w-7xl items-center gap-9 px-5 py-14 sm:px-6 sm:py-16 lg:grid-cols-[1.15fr_.85fr] lg:px-8 lg:py-20">
        <div class="max-w-2xl">
            <p class="mb-4 flex items-center gap-3 font-display text-lg italic text-[#e9c18b] sm:text-xl"><span class="h-px w-8 bg-[#d5a96d]"></span>Selamat Datang di Galeria<span class="h-px w-8 bg-[#d5a96d]"></span></p>
            <h1 class="max-w-2xl text-5xl font-semibold leading-[1.04] tracking-tight sm:text-6xl lg:text-7xl">Karya Seni Indah,<br>Untuk <span class="font-display italic font-medium text-[#e8bd7e]">Inspirasi</span><br class="hidden sm:block"> Tanpa Batas</h1>
            <p class="mt-5 max-w-lg text-sm leading-7 text-[#f6e9dc] sm:text-base">Temukan koleksi lukisan terbaik dari seniman berbakat dan rasakan keindahan seni dalam setiap goresannya.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ route('catalog') }}" class="btn border-[#d6a45f] bg-wine px-7 py-3.5">Jelajahi Koleksi <span aria-hidden="true">→</span></a>
                @if ($session)<a href="{{ route('sessions.show', $session) }}" class="btn border-white/70 bg-white/10 px-6 py-3.5 text-white shadow-none backdrop-blur hover:bg-white hover:text-wine">{{ $session->title }}</a>@endif
            </div>
            <div class="mt-9 flex items-center gap-2"><span class="h-1.5 w-8 rounded-full bg-[#e9bd7c]"></span><span class="h-1.5 w-2 rounded-full bg-white/50"></span><span class="h-1.5 w-2 rounded-full bg-white/50"></span></div>
        </div>
        <div class="lg:justify-self-end">
            <div class="hero-panel max-w-sm rounded-[26px] border border-white/70 p-6 text-ink sm:p-7">
                <span class="chip mb-4">Ruang Inspirasi</span>
                <h2 class="text-3xl font-bold leading-tight">Seni dalam<br>Setiap Cerita</h2>
                <p class="mt-3 text-sm leading-6 text-muted">Jelajahi karya pilihan, kenali senimannya, dan temukan cerita di balik setiap lukisan.</p>
                @if ($session)
                    <div class="mt-5 rounded-xl border border-[#e8d4c0] bg-white/75 p-3"><p class="text-[10px] font-bold uppercase tracking-[.16em] text-wine">Sesi pilihan</p><p class="mt-1 font-display text-lg font-semibold">{{ $session->title }}</p><a href="{{ route('sessions.show', $session) }}" class="mt-3 inline-flex items-center gap-2 text-xs font-bold text-wine">Lihat detail <span>→</span></a></div>
                @else
                    <div class="mt-5 rounded-xl border border-[#e8d4c0] bg-white/75 p-3"><p class="text-[10px] font-bold uppercase tracking-[.16em] text-wine">Temukan karya istimewa</p><p class="mt-1 text-sm text-muted">Koleksi seni terkurasi menanti untuk kamu jelajahi.</p></div>
                @endif
                <a href="{{ route('catalog') }}" class="btn mt-5 w-full">Lihat Koleksi <span>→</span></a>
            </div>
        </div>
    </div>
    <div class="pointer-events-none absolute bottom-0 left-0 right-0 h-8 rounded-t-[50%] bg-cream"></div>
</section>

<section class="relative mx-auto max-w-7xl px-5 pt-7 sm:px-6 lg:px-8">
    <div class="mb-7 text-center"><p class="section-kicker">Galeri Pilihan</p><h2 class="mt-2 text-3xl font-bold text-wine sm:text-4xl">Jelajahi per Medium</h2><p class="mt-2 text-sm text-muted">Temukan karya berdasarkan media dan karakter seni favoritmu.</p></div>
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($mediums as $m)
            <a href="{{ route('catalog', ['medium' => $m]) }}" class="group text-center">
                <div class="arch aspect-[1/1.12] bg-sand transition duration-300 group-hover:-translate-y-1 group-hover:shadow-xl"><x-art :artwork="(object) ['id' => $loop->index, 'palette' => ($loop->index % 5) + 1, 'image_path' => $covers[$m] ?? null, 'title' => $m]" /></div>
                <span class="mt-3 inline-flex rounded-full border border-line bg-white px-4 py-2 text-xs font-bold text-ink shadow-sm transition group-hover:border-wine group-hover:text-wine sm:text-sm">{{ $m }}</span>
            </a>
        @endforeach
    </div>
</section>

<section class="feature-strip mt-12 text-white">
    <div class="mx-auto grid max-w-7xl gap-5 px-5 py-6 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
        @foreach ([['Deposit aman', 'Paddle terbit setelah verifikasi', '◇'], ['Tawaran real-time', 'Harga bergerak serentak', '↗'], ['Anti-sniping', '+2 menit di menit terakhir', '◷'], ['Sertifikat keaslian', 'QR terbit setelah lunas', '✧']] as [$t, $s, $icon])
            <div class="flex items-center gap-3 border-white/20 sm:border-r sm:px-3 last:border-0"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-[#e4bd82] text-2xl text-[#e4bd82]">{{ $icon }}</span><div><div class="font-display text-base font-semibold">{{ $t }}</div><div class="mt-1 text-xs text-[#f0d8ca]">{{ $s }}</div></div></div>
        @endforeach
    </div>
</section>

<section class="mx-auto mt-14 max-w-7xl px-5 sm:px-6 lg:px-8">
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4"><div><p class="section-kicker">Koleksi Terpopuler</p><h2 class="mt-2 text-3xl font-bold text-wine sm:text-4xl">Pilihan Lukisan Favorit</h2><p class="mt-2 text-sm text-muted">Karya-karya pilihan yang tersedia di Galeria.</p></div><a href="{{ route('catalog') }}" class="btn btn-outline px-5 py-2.5">Lihat Semua <span>→</span></a></div>
    @if ($featured->isEmpty())
        <p class="card text-center text-muted">Belum ada lot terjadwal. Kurator sedang menyiapkan sesi berikutnya.</p>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">@foreach ($featured as $lot)<x-lot-card :lot="$lot" />@endforeach</div>
    @endif
</section>

<section class="mx-auto mt-14 max-w-7xl px-5 sm:px-6 lg:px-8">
    <div class="relative overflow-hidden rounded-[26px] bg-[#6e1828] px-6 py-9 text-cream shadow-[0_16px_35px_rgba(80,24,34,.16)] sm:px-10 lg:flex lg:items-center lg:justify-between lg:gap-8">
        <div class="absolute -right-10 -top-24 h-64 w-64 rounded-full border border-[#e2bd8a]/25"></div>
        <div class="relative"><p class="font-display text-xl italic text-[#e9c18b]">Untuk seniman</p><h2 class="mt-1 text-3xl font-bold sm:text-4xl">Pamerkan karya Anda di Galeria</h2><p class="mt-3 max-w-xl text-sm leading-6 text-[#f0d9d0]">Ajukan karya untuk dikurasi, tetapkan harga cadangan, dan terima 70% dari harga palu setelah lot terjual.</p></div>
        <a href="{{ route('register') }}" class="btn btn-light relative mt-6 shrink-0 lg:mt-0">Daftar sebagai seniman <span>→</span></a>
    </div>
</section>
@endsection
