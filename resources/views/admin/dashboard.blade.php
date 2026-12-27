@extends('layouts.app')
@section('content')
<x-banner title="Dasbor admin" sub="Ruang kontrol" :crumbs="['Admin' => null]" />
<div class="g-page bg-admin">
<section class="mx-auto max-w-7xl px-6 py-6">
    <div class="flex flex-wrap items-center justify-end gap-3">
        <div class="flex flex-wrap gap-3"><a class="g-btn g-btn-sm" href="{{ route('admin.payments') }}">Verifikasi pembayaran ({{ \App\Models\Payment::where('status', 'review')->count() }})</a><a class="g-btn g-btn-ghost g-btn-sm" href="{{ route('admin.users') }}">Pengguna</a><a class="g-btn g-btn-ghost g-btn-sm" href="{{ route('admin.orders') }}">Pesanan</a><a class="g-btn g-btn-ghost g-btn-sm" href="{{ route('admin.audit') }}">Audit log</a></div></div>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">@foreach ($stats as $k => $v)<div class="g-stat"><div class="g-label">{{ $k }}</div><div class="g-title text-4xl">{{ number_format($v, 0, ',', '.') }}</div></div>@endforeach</div>
    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">@foreach ($revenue as $k => $v)<div class="g-stat g-stat-wine"><div class="g-label">{{ $k }}</div><div class="g-title text-xl">@rp($v)</div></div>@endforeach</div>
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="g-card"><h2 class="g-title g-h2">Lot berlangsung</h2>
            @forelse ($live as $l)<a href="{{ route('lots.show', $l) }}" class="mt-2 flex justify-between border-t py-2 text-sm" style="border-color:var(--g-line)"><span>Lot {{ $l->lot_number }} · {{ $l->artwork->title }}</span><b>@rp($l->current_price ?: $l->starting_price)</b></a>@empty<p class="g-muted mt-2 text-sm">Tidak ada.</p>@endforelse</div>
        <div class="g-card"><h2 class="g-title g-h2">Aktivitas terbaru</h2>
            @foreach ($logs as $log)<div class="mt-2 flex justify-between border-t py-2 text-sm" style="border-color:var(--g-line)"><span>{{ $log->action }} <span class="g-muted">{{ $log->user?->name ?? 'sistem' }}</span></span><span class="g-muted">{{ $log->created_at->diffForHumans() }}</span></div>@endforeach</div>
    </div>
</section>
</div>
@endsection
