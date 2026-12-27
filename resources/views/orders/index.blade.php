@extends('layouts.app')
@section('content')
<x-banner title="Pesanan saya" photo="pesanan" :crumbs="['Pesanan' => null]" />
<div class="g-page bg-pesanan">
<section class="mx-auto max-w-4xl px-6 py-6">
    @forelse ($orders as $o)
        <a href="{{ route('orders.show', $o) }}" class="g-card mt-4 flex items-center gap-5 transition hover:-translate-y-0.5">
            <div class="g-arch aspect-[4/5] w-20 shrink-0"><x-art :artwork="$o->lot->artwork" /></div>
            <div class="flex-1"><h3 class="g-title text-xl">{{ $o->lot->artwork->title }}</h3><p class="g-muted text-sm">Harga palu @rp($o->hammer_price) · yang harus dibayar @rp($o->amount_due)</p></div>
            <span class="g-chip {{ $o->status === 'paid' ? 'g-chip-ok' : ($o->status === 'expired' ? 'g-chip-bad' : '') }}">{{ ['paid' => 'Lunas', 'pending' => 'Menunggu bayar', 'expired' => 'Kedaluwarsa'][$o->status] }}</span>
        </a>
    @empty<p class="g-card g-muted mt-6">Belum ada pesanan. Pesanan muncul setelah Anda memenangkan lot.</p>@endforelse
</section>
</div>
@endsection
