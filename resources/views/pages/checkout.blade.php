@extends('layouts.app')
@section('content')
<x-banner :back="route('orders.index')" back-label="Kembali ke pesanan" title="Pembayaran" :crumbs="['Gateway pembayaran' => null]" />
<div class="g-page bg-checkout">
<section class="mx-auto max-w-lg px-6 py-8">
    <div class="g-card text-center">
        <span class="g-chip g-chip-gold">Transfer manual</span>
        <h2 class="g-title mt-4" style="font-size:2.6rem;color:var(--g-maroon)">@rp($payment->amount)</h2>
        <hr class="g-rule">
        <p class="g-muted text-sm">{{ $payment->type === 'deposit' ? 'Deposit peserta lelang' : 'Pelunasan karya' }} · {{ $payment->reference }}</p>
        @if ($payment->status === 'paid')
            <p class="g-ok mt-6 font-semibold">Pembayaran sudah diverifikasi. Lunas.</p>
            <a class="g-btn mt-4" href="{{ route('gateway.receipt', $payment->reference) }}">Lihat struk pembayaran</a>
            <a class="g-btn g-btn-ghost mt-4" href="{{ $payment->type === 'order' ? route('orders.show', $payment->payable_id) : route('sessions.show', \App\Models\Registration::find($payment->payable_id)->auction_session_id) }}">Lanjutkan</a>
        @elseif ($payment->status === 'review')
            <p class="mt-6 font-semibold">Menunggu verifikasi Admin.</p>
            <p class="g-muted mt-2 text-sm">Buka lagi halaman ini untuk melihat hasilnya.</p>
        @else
            @if ($payment->status === 'rejected')<p class="g-bad mt-4 text-sm">Bukti ditolak: {{ $payment->payload['alasan'] ?? '' }}. Silakan unggah ulang.</p>@endif
            @if ($payment->amount > 0)<p class="mt-5 text-sm">Transfer tepat sejumlah di atas ke:<br><b>{{ config('galeria.rekening') }}</b></p>@endif
            <form method="POST" action="{{ route('gateway.pay', $payment->reference) }}" enctype="multipart/form-data" class="mt-4">@csrf
                @if ($payment->amount > 0)
                    <label class="block text-sm font-semibold" for="bukti">Foto bukti transfer (maks. 2 MB)</label>
                    <input id="bukti" type="file" name="bukti" accept="image/jpeg,image/png,image/webp" required class="mt-2 w-full text-sm">
                @endif
                <button class="g-btn mt-4 w-full">{{ $payment->amount > 0 ? 'Kirim bukti transfer' : 'Selesaikan' }}</button>
            </form>
        @endif
    </div>
</section>
</div>
@endsection
