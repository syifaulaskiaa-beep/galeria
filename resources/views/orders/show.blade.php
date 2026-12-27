@extends('layouts.app')
@section('content')
@php($a = $order->lot->artwork)
<x-banner :back="route('orders.index')" back-label="Kembali ke pesanan" title="Rincian pesanan" photo="pesanan" :crumbs="['Pesanan' => route('orders.index'), $a->title => null]" />
<div class="g-page bg-pesanan">
<section class="mx-auto grid max-w-5xl gap-8 px-6 py-6 md:grid-cols-2">
    <div class="g-plinth-light"><div class="g-arch mx-auto aspect-[4/5] max-w-xs"><x-art :artwork="$a" /></div></div>
    <div>
        <h2 class="g-title g-h1">{{ $a->title }}</h2><p class="g-muted">{{ $a->artist->name }} · {{ $a->medium }}, {{ $a->year }}</p>
        <div class="g-card mt-5 space-y-2 text-sm">
            <div class="flex justify-between"><span>Harga palu</span><b>@rp($order->hammer_price)</b></div>
            <div class="flex justify-between"><span>Deposit dipotongkan</span><b>- @rp($order->deposit_credit)</b></div>
            <div class="flex justify-between border-t pt-2 text-base" style="border-color:var(--g-gold)"><span>Yang harus dibayar</span><b class="g-title text-xl" style="color:var(--g-maroon)">@rp($order->amount_due)</b></div>
            <p class="g-muted text-xs">Batas bayar {{ $order->due_at->translatedFormat('d F Y, H.i') }} WIB</p>
        </div>
@php($struk = \App\Models\Payment::where(['type' => 'order', 'payable_id' => $order->id, 'status' => 'paid'])->latest('id')->first())
        @if ($struk)<a href="{{ route('gateway.receipt', $struk->reference) }}" class="g-btn g-btn-ghost mt-5 w-full">Lihat struk pembayaran</a>@endif
        @if ($order->status === 'pending')<form method="POST" action="{{ route('orders.pay', $order) }}" class="mt-5">@csrf<button class="g-btn w-full">Bayar sekarang</button></form>
        @elseif ($order->status === 'paid' && $order->certificate)<a href="{{ route('orders.certificate', $order) }}" class="g-btn mt-5 w-full">Lihat sertifikat keaslian</a>
        @else<p class="g-bad mt-5">Pesanan kedaluwarsa karena melewati batas bayar.</p>@endif
    </div>
</section>
</div>
@endsection
