@extends('layouts.app')
@section('content')
@php($a = $lot->artwork)
@php($balik = str_starts_with(url()->previous(), route('catalog')) ? url()->previous() : route('catalog'))
<x-banner title="Ruang Lelang" photo="lelang" :back="$balik" :crumbs="['Sesi lelang' => route('sessions.show', $lot->session), $a->title => null]" />
<div class="g-page bg-lelang">
<section class="mx-auto grid max-w-7xl gap-10 px-6 py-6 lg:grid-cols-2">
    <div>
        <div class="g-plinth"><div class="g-arch mx-auto aspect-[4/5] max-w-md"><x-art :artwork="$a" /></div></div>
        <div class="g-card mt-6">
            <h2 class="g-title g-h2">Tentang karya</h2>
            <hr class="g-rule">
            <dl class="grid grid-cols-2 gap-4 text-sm">
                <div><dt class="g-label">Medium</dt><dd>{{ $a->medium }}, {{ $a->year }}</dd></div>
                <div><dt class="g-label">Ukuran</dt><dd>{{ $a->dimensions ?: '-' }}</dd></div>
                <div><dt class="g-label">Seniman</dt><dd>{{ $a->artist->name }}</dd></div>
                <div><dt class="g-label">Sesi</dt><dd><a class="g-link" href="{{ route('sessions.show', $lot->session) }}">{{ $lot->session->title }}</a></dd></div>
            </dl>
            @if ($a->description)<p class="g-muted mt-4 text-sm leading-relaxed">{{ $a->description }}</p>@endif
        </div>
    </div>

    <div>
        <p class="g-eyebrow">Lot {{ $lot->lot_number }} · {{ $lot->session->title }}</p>
        <h2 class="g-title g-h1 mt-1">{{ $a->title }}</h2>

        <div id="bid-room" class="g-card mt-5" data-state-url="{{ route('lots.state', $lot) }}" data-initial="{{ json_encode($state->getData()) }}">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <div class="g-label">Harga saat ini</div>
                    <div class="g-title g-price" data-price></div>
                    <div class="mt-1 text-sm" data-leader></div>
                    <div class="text-sm" data-reserve></div>
                </div>
                <div class="text-right">
                    <div class="g-label">Sisa waktu</div>
                    <div class="g-title g-clock" data-countdown>--:--</div>
                    <div class="g-muted text-xs" data-ext></div>
                </div>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                <span class="g-chip" data-status></span>
                <span class="g-chip g-chip-ok hidden" data-you>Anda memimpin</span>
            </div>

            @auth
                @if ($registration && $registration->status === 'active')
                    <hr class="g-rule">
                    <p class="text-sm">Nomor paddle Anda: <b class="g-title text-xl" style="color:var(--g-maroon)">#{{ $registration->paddle_number }}</b></p>
                    <form data-ajax method="POST" action="{{ route('lots.bid', $lot) }}" class="mt-3 flex gap-3">@csrf
                        <input name="amount" type="number" class="g-field w-full" inputmode="numeric" aria-label="Jumlah tawaran" required>
                        <button class="g-btn shrink-0">Tawar</button>
                    </form>
                    <p class="g-muted mt-1 text-xs">Tawaran minimum <b data-min></b></p>
                    <form data-ajax method="POST" action="{{ route('lots.autobid', $lot) }}" class="mt-4 flex gap-3">@csrf
                        <input name="max_amount" type="number" class="g-field w-full" placeholder="Batas auto-bid" aria-label="Batas auto-bid" required>
                        <button class="g-btn g-btn-ghost shrink-0">Aktifkan auto-bid</button>
                    </form>
                    <p class="g-muted mt-1 text-xs" data-myauto></p>
                    <p data-msg class="mt-3 text-sm" role="status"></p>
                @else
                    <div class="g-note mt-5">Untuk menawar, daftar ke sesi ini dan bayar deposit <b>@rp(config('galeria.deposit'))</b>. Deposit dikembalikan jika Anda tidak menang atau dipotongkan dari harga bila menang.
                        <form method="POST" action="{{ route('sessions.register', $lot->session) }}" class="mt-3">@csrf<button class="g-btn">Daftar &amp; bayar deposit</button></form></div>
                @endif
            @else
                <div class="g-note mt-5"><a href="{{ route('login') }}" class="g-link font-semibold">Masuk</a> atau <a href="{{ route('register') }}" class="g-link font-semibold">daftar</a> untuk ikut menawar.</div>
            @endauth

            <h2 class="g-title g-h2 mt-6 border-t pt-4" style="border-color:var(--g-line)">Riwayat tawaran</h2>
            <ul data-bids></ul>
        </div>

    </div>
</section>
</div>
@endsection
