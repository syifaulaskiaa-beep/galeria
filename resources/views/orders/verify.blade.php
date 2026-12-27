@extends('layouts.app')
@section('content')
<x-banner :back="route('home')" back-label="Kembali ke beranda" title="Verifikasi sertifikat" :crumbs="['Verifikasi' => null]" />
<div class="g-page bg-sertifikat">
<section class="mx-auto max-w-xl px-6 py-8">
    @if ($certificate && $order)
        <div class="g-cert"><div class="g-cert-inner" style="padding:2.5rem 1.5rem">
            <div class="g-cert-seal">✓</div>
            <p class="mt-3"><span class="g-chip g-chip-ok">Sertifikat sah</span></p>
            <h2 class="g-title mt-3 text-3xl" style="color:var(--g-maroon)">{{ $order->lot->artwork->title }}</h2>
            <p class="g-muted">{{ $order->lot->artwork->artist->name }} · {{ $order->lot->artwork->medium }}, {{ $order->lot->artwork->year }}</p>
            <hr class="g-rule">
            <p class="text-sm">Diterbitkan {{ $certificate->issued_at->translatedFormat('d F Y') }}</p>
            <p class="font-mono tracking-widest" style="color:var(--g-maroon)">{{ $certificate->code }}</p>
        </div></div>
    @else
        <div class="g-card text-center"><span class="g-chip g-chip-bad">Tidak ditemukan</span><h2 class="g-title mt-3 text-2xl">Kode sertifikat tidak dikenali</h2><p class="g-muted mt-2 text-sm">Periksa kembali kode atau pindai ulang QR pada sertifikat.</p></div>
    @endif
</section>
</div>
@endsection
