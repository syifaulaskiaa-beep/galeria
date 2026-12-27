@extends('layouts.app')
@section('content')
<x-banner :title="$session->title" photo="sesi" :back="route('catalog')" sub="Sesi lelang" :crumbs="['Sesi lelang' => null]" />
<div class="g-page bg-sesi">
<section class="mx-auto max-w-7xl px-6 py-6">
    <p class="g-muted max-w-2xl">{{ $session->description }}</p>
    <div class="mt-4 flex flex-wrap items-center gap-3 text-sm">
        <span class="g-chip">Mulai {{ $session->starts_at->translatedFormat('d F Y, H.i') }} WIB</span>
        @if ($session->preview_at)<span class="g-chip">Pratinjau {{ $session->preview_at->translatedFormat('d F Y') }}</span>@endif
    </div>

    <div class="g-card mt-6">
        @if ($registration?->status === 'active')
            <p>Anda terdaftar sebagai peserta. Nomor paddle: <b class="g-title text-2xl" style="color:var(--g-maroon)">#{{ $registration->paddle_number }}</b></p>
            @php($struk = \App\Models\Payment::where(['type' => 'deposit', 'payable_id' => $registration->id, 'status' => 'paid'])->latest('id')->first())
            @if ($struk)<a href="{{ route('gateway.receipt', $struk->reference) }}" class="g-btn g-btn-ghost g-btn-sm mt-3">Lihat struk deposit</a>@endif
        @elseif (in_array($session->status, ['scheduled', 'live']))
            <p class="mb-3 text-sm">Deposit peserta <b>@rp($deposit)</b>. Nomor paddle terbit otomatis setelah pembayaran terkonfirmasi.</p>
            @auth<form method="POST" action="{{ route('sessions.register', $session) }}">@csrf<button class="g-btn">Daftar &amp; bayar deposit</button></form>
            @else<a href="{{ route('login') }}" class="g-btn">Masuk untuk mendaftar</a>@endauth
        @else
            <p class="g-muted">Sesi ini sudah ditutup.</p>
        @endif
    </div>

    <div class="g-lightzone mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">@foreach ($session->lots as $lot)<x-lot-card :lot="$lot" />@endforeach</div>
</section>
</div>
@endsection
