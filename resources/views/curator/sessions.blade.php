@extends('layouts.app')
@section('content')
<x-banner :back="route('curator.queue')" back-label="Kembali ke kurasi" title="Sesi lelang" photo="sesi" sub="Meja kurator" :crumbs="['Kurasi' => route('curator.queue'), 'Sesi lelang' => null]" />
<div class="g-page bg-kurator">
<section class="mx-auto max-w-5xl px-6 py-6">
    <form method="POST" action="{{ route('curator.sessions.store') }}" class="g-card mt-6 grid gap-4 sm:grid-cols-2">@csrf
        <div class="sm:col-span-2"><label class="g-label" for="title">Judul sesi</label><input id="title" name="title" class="g-field w-full" required></div>
        <div class="sm:col-span-2"><label class="g-label" for="description">Deskripsi</label><textarea id="description" name="description" rows="2" class="g-field w-full"></textarea></div>
        <div><label class="g-label" for="preview_at">Pratinjau</label><input id="preview_at" name="preview_at" type="datetime-local" class="g-field w-full"></div>
        <div><label class="g-label" for="starts_at">Lelang dimulai</label><input id="starts_at" name="starts_at" type="datetime-local" class="g-field w-full" required></div>
        <div class="sm:col-span-2"><button class="g-btn">Buat sesi (draf)</button></div>
    </form>

    @foreach ($sessions as $s)
        <div class="g-card mt-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div><h2 class="g-title text-xl">{{ $s->title }}</h2><p class="g-muted text-sm">{{ $s->starts_at->translatedFormat('d F Y, H.i') }} · {{ $s->lots_count }} lot · <span class="g-chip">{{ ['draft' => 'Draf', 'scheduled' => 'Terjadwal', 'live' => 'Berlangsung', 'closed' => 'Ditutup'][$s->status] }}</span></p></div>
                @if ($s->status === 'draft')<form method="POST" action="{{ route('curator.sessions.publish', $s) }}">@csrf<button class="g-btn">Terbitkan</button></form>@endif
            </div>
            @if ($s->status !== 'closed' && $approved->isNotEmpty())
                <form method="POST" action="{{ route('curator.sessions.lots', $s) }}" class="mt-4 flex flex-wrap gap-3">@csrf
                    <select name="artwork_id" class="g-field min-w-0 flex-1" aria-label="Karya">@foreach ($approved as $a)<option value="{{ $a->id }}">{{ $a->title }} ({{ $a->artist->name }})</option>@endforeach</select>
                    <input name="duration_minutes" type="number" value="30" min="5" max="240" class="g-field w-28" aria-label="Durasi menit">
                    <button class="g-btn g-btn-ghost">Tambah lot</button>
                </form>
            @endif
        </div>
    @endforeach
</section>
</div>
@endsection
