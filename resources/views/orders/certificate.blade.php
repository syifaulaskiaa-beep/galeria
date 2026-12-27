@extends('layouts.app')
@section('content')
@php($a = $order->lot->artwork)
<div class="g-page bg-sertifikat">
<section class="mx-auto max-w-3xl px-6 py-6">
    <div class="g-cert"><div class="g-cert-inner">
        <div class="g-cert-seal">G</div>
        <p class="g-title mt-3 text-sm" style="letter-spacing:.45em;color:var(--g-muted)">GALERIA</p>
        <h1 class="g-title mt-2" style="font-size:clamp(2rem,5vw,2.9rem);color:var(--g-maroon)">Sertifikat Keaslian</h1>
        <hr class="g-rule" style="max-width:240px;margin-left:auto;margin-right:auto">
        <p class="g-muted mt-4 text-sm">Dengan ini dinyatakan bahwa karya</p>
        <p class="g-title mt-1" style="font-size:2.1rem;font-style:italic">{{ $a->title }}</p>
        <p class="mt-1">{{ $a->medium }}, {{ $a->year }} · {{ $a->dimensions }}</p>
        <p class="g-muted mt-1 text-sm">karya {{ $a->artist->name }}</p>
        <p class="mt-5 text-sm">telah dimiliki oleh <b>{{ $order->buyer->name }}</b> pada {{ $certificate->issued_at->translatedFormat('d F Y') }} seharga <b>@rp($order->hammer_price)</b>.</p>
        <div class="g-qr mx-auto mt-6 h-44 w-44">{!! $qr !!}</div>
        <p class="mt-3 font-mono text-sm tracking-widest" style="color:var(--g-maroon)">{{ $certificate->code }}</p>
        <p class="g-muted text-xs">Pindai untuk memeriksa keaslian · {{ $url }}</p>
    </div></div>
    <p class="no-print mt-5 text-center"><button onclick="window.print()" class="g-btn g-btn-ghost">Cetak</button></p>
</section>
</div>
@endsection
