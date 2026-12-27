@extends('layouts.app')
@section('content')
<x-banner :back="route('artist.artworks.index')" back-label="Kembali ke karya saya" title="Pendapatan" photo="seniman" sub="Studio seniman" :crumbs="['Karya saya' => route('artist.artworks.index'), 'Pendapatan' => null]" />
<div class="g-page bg-seniman">
<section class="mx-auto max-w-4xl px-6 py-6">
    <div class="g-card mt-6 overflow-x-auto"><table class="g-table">
        <thead><tr><th>Karya</th><th>Harga palu</th><th>Bagian Anda (70%)</th><th>Status</th></tr></thead>
        <tbody>@forelse ($orders as $o)<tr><td>{{ $o->lot->artwork->title }}</td><td>@rp($o->hammer_price)</td><td><b>@rp($o->artist_share)</b></td><td>{{ ['paid' => 'Lunas', 'pending' => 'Menunggu bayar', 'expired' => 'Kedaluwarsa'][$o->status] }}</td></tr>
        @empty<tr><td colspan="4" class="g-muted py-6">Belum ada karya terjual.</td></tr>@endforelse</tbody></table></div>
</section>
</div>
@endsection
