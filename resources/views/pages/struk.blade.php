@extends('layouts.app')
@section('content')
<style>@media print { body * { visibility: hidden } #struk, #struk * { visibility: visible } #struk { position: absolute; left: 0; top: 0; width: 100% } .no-print { display: none } }</style>
<section class="mx-auto max-w-lg px-6 py-8">
    <div class="g-card" id="struk">
        <h2 class="g-title text-center text-2xl" style="color:var(--g-maroon)">Galeria</h2>
        <p class="text-center text-sm font-semibold">Struk Pembayaran</p>
        <hr class="g-rule">
        @foreach ([
            'No. referensi' => $payment->reference,
            'Nama pembayar' => $buyer->name,
            'Pembayaran' => $payment->type === 'deposit' ? 'Deposit peserta lelang' : 'Pelunasan karya',
            'Metode' => 'Transfer manual',
            'Jumlah' => 'Rp '.number_format($payment->amount, 0, ',', '.'),
            'Diverifikasi' => $payment->paid_at->translatedFormat('d F Y, H.i').' WIB',
            'Status' => 'LUNAS',
        ] as $label => $isi)
            <div class="flex justify-between gap-4 py-1 text-sm"><span class="g-muted">{{ $label }}</span><b class="text-right">{{ $isi }}</b></div>
        @endforeach
        <hr class="g-rule">
        <p class="g-muted text-center text-xs">Diverifikasi oleh Admin Galeria.</p>
        <button type="button" class="g-btn no-print mt-4 w-full" onclick="window.print()">Cetak / simpan PDF</button>
    </div>
</section>
@endsection
