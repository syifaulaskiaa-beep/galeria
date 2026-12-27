@extends('layouts.app')
@section('content')
<div class="g-page bg-daftar">
<section class="mx-auto max-w-5xl px-6 py-6">
    <div class="g-split">
        <div class="g-split-art" aria-hidden="true">
            <div class="g-split-arch"></div>
            <p class="g-title mt-5 text-2xl">Galeria</p>
            <p class="text-xs tracking-widest" style="opacity:.8">PAMERAN &amp; LELANG SENI</p>
        </div>
        <div class="g-split-form">
            <h1 class="g-title g-h1">Daftar</h1>
            <p class="g-muted mt-1 text-sm">Buat akun untuk menawar atau memamerkan karya.</p>
            <form method="POST" action="{{ route('register') }}" class="mt-5 space-y-4">@csrf
                <div><label class="g-label" for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name') }}" class="g-field w-full" required></div>
                <div><label class="g-label" for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" class="g-field w-full" required></div>
                <div><label class="g-label" for="phone">Telepon (opsional)</label><input id="phone" name="phone" value="{{ old('phone') }}" class="g-field w-full"></div>
                <div><label class="g-label" for="role">Saya mendaftar sebagai</label>
                    <select id="role" name="role" class="g-field w-full"><option value="bidder" @selected(old('role') === 'bidder')>Penawar / kolektor</option><option value="artist" @selected(old('role') === 'artist')>Seniman</option></select></div>
                <div><label class="g-label" for="password">Kata sandi</label><input id="password" name="password" type="password" class="g-field w-full" required></div>
                <div><label class="g-label" for="password_confirmation">Ulangi kata sandi</label><input id="password_confirmation" name="password_confirmation" type="password" class="g-field w-full" required></div>
                <button class="g-btn w-full">Buat akun</button>
                <p class="g-muted text-center text-xs">Sudah punya akun? <a href="{{ route('login') }}" class="g-link font-semibold">Masuk</a></p>
            </form>
        </div>
    </div>
</section>
</div>
@endsection
