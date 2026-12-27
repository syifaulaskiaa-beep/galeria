@extends('layouts.app')
@section('content')
<x-banner title="Karya saya" photo="seniman" sub="Studio seniman" :crumbs="['Karya saya' => null]" />
<div class="g-page bg-seniman">
<section class="mx-auto max-w-7xl px-6 py-6">
    <div class="flex flex-wrap items-center justify-end gap-3">
        <div class="flex gap-3"><a href="{{ route('artist.earnings') }}" class="g-btn g-btn-ghost">Pendapatan</a><a href="{{ route('artist.artworks.create') }}" class="g-btn">+ Ajukan karya</a></div>
    </div>
    @if ($artworks->isEmpty())<p class="g-card g-muted mt-6">Belum ada karya. Ajukan karya pertama Anda untuk dikurasi.</p>@endif
    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($artworks as $a)
            <div class="g-card g-pad-sm">
                <div class="g-arch mx-auto aspect-[4/5]"><x-art :artwork="$a" /></div>
                <h3 class="g-title mt-3 text-lg">{{ $a->title }}</h3>
                <p class="g-muted text-xs">{{ $a->medium }}, {{ $a->year }}</p>
                <span class="g-chip mt-2 {{ $a->status === 'rejected' ? 'g-chip-bad' : (in_array($a->status, ['approved', 'listed', 'sold']) ? 'g-chip-ok' : '') }}">{{ $a->statusLabel() }}</span>
                @if ($a->curator_note)<p class="g-muted mt-2 text-xs">Catatan kurator: {{ $a->curator_note }}</p>@endif
                @if ($a->lot)<a class="g-link mt-2 block text-sm" href="{{ route('lots.show', $a->lot) }}">Lihat lot</a>@endif
            </div>
        @endforeach
    </div>
</section>
</div>
@endsection
