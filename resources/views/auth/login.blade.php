@extends('layouts.app')
@section('content')
<section class="relative isolate overflow-hidden bg-gradient-to-br from-[#f1e1d3] via-cream to-[#f8eee5]">
    <div class="absolute -left-20 top-12 -z-10 h-72 w-72 rounded-full border border-[#bd9252]/25"></div><div class="absolute -right-20 bottom-0 -z-10 h-80 w-80 rounded-full border border-[#bd9252]/25"></div>
    <div class="mx-auto grid max-w-6xl gap-8 px-5 py-12 sm:px-6 lg:grid-cols-[.82fr_1.18fr] lg:items-start lg:py-16">
        <div class="relative overflow-hidden rounded-[26px] bg-[#5b1422] p-7 text-cream shadow-[0_18px_45px_rgba(75,25,32,.18)] sm:p-9">
            <div class="absolute -right-12 -top-16 h-56 w-56 rounded-full border border-[#e4bd82]/30"></div>
            <p class="relative font-display text-lg italic text-[#e9c18b]">Selamat datang kembali</p><h1 class="relative mt-3 text-4xl font-bold leading-tight sm:text-5xl">Masuk ke<br> dunia Galeria</h1>
            <p class="relative mt-4 max-w-sm text-sm leading-7 text-[#f0d9d0]">Temukan karya seni istimewa, ikuti proses lelang, dan nikmati pengalaman seni dalam satu tempat.</p>
            <div class="relative mt-8 overflow-hidden rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur"><p class="text-[10px] font-bold uppercase tracking-[.2em] text-[#e9c18b]">Galeria · Pameran &amp; Lelang Seni</p><p class="mt-2 font-display text-xl italic">“Setiap karya memiliki cerita.”</p></div>
        </div>
        <div class="space-y-6">
            <div class="card p-6 sm:p-8">
                <p class="section-kicker">Akses akun</p><h2 class="mt-2 text-3xl font-bold text-wine">Masuk</h2><p class="mt-2 text-sm text-muted">Masukkan email dan kata sandi untuk melanjutkan.</p>
                <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">@csrf
                    <div><label class="label" for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" class="field" placeholder="nama@email.com" required autofocus></div>
                    <div><label class="label" for="password">Kata sandi</label><input id="password" name="password" type="password" class="field" placeholder="Masukkan kata sandi" required></div>
                    <label class="flex items-center gap-2 text-sm text-muted"><input type="checkbox" name="remember" class="rounded border-line text-wine focus:ring-wine"> Ingat saya</label>
                    <button class="btn w-full py-3.5">Masuk ke Galeria <span>→</span></button>
                    <p class="text-center text-sm text-muted">Belum punya akun? <a class="font-bold text-wine underline decoration-[#bd9252] underline-offset-4" href="{{ route('register') }}">Daftar</a></p>
                </form>
            </div>

            @if (count($demo))
            <div class="card p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="section-kicker">Akses penilaian</p><h2 class="mt-1 text-2xl font-bold text-wine">Akun demo</h2></div><span class="rounded-full bg-[#f7eee6] px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-wine">Masuk cepat</span></div>
                <p class="mt-2 text-sm leading-6 text-muted">Pilih akun yang tersedia untuk langsung masuk tanpa mengisi email dan kata sandi secara manual. Kata sandi semua akun: <code class="rounded-lg bg-[#f4e8dc] px-2 py-1 font-mono text-xs font-bold text-wine">{{ $demoPassword }}</code></p>
                @php($labels = ['admin' => 'Admin', 'curator' => 'Kurator', 'artist' => 'Seniman', 'bidder' => 'Penawar'])
                @foreach ($labels as $role => $label)
                    @php($rows = collect($demo)->where('role', $role))
                    @if ($rows->isNotEmpty())
                        <h3 class="mb-2 mt-5 text-[10px] font-extrabold uppercase tracking-[.2em] text-muted">{{ $label }}</h3>
                        <div class="space-y-2">
                            @foreach ($rows as $acc)
                                <form method="POST" action="{{ route('login.demo') }}" class="group flex items-center gap-3 rounded-2xl border border-line bg-[#fffaf5] p-3 transition hover:border-[#c89c63] hover:bg-[#fff5e9]">@csrf
                                    <input type="hidden" name="email" value="{{ $acc['email'] }}">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-[#e4c9a9] bg-[#f1e1d3] font-display text-lg font-bold text-wine">{{ mb_substr($acc['name'], 0, 1) }}</span>
                                    <div class="min-w-0 flex-1"><div class="truncate text-sm font-bold text-ink">{{ $acc['name'] }}</div><div class="truncate text-[11px] text-muted">{{ $acc['email'] }}</div><div class="mt-0.5 text-[10px] text-muted">{{ $acc['note'] }}</div></div>
                                    <button class="inline-flex shrink-0 items-center gap-2 rounded-full bg-wine px-4 py-2 text-xs font-bold text-white transition group-hover:bg-[#5e1422]">Masuk <span>→</span></button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>
            @endif
        </div>
    </div>
</section>
@endsection
