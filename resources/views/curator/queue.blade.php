@extends('layouts.app')
@section('content')
<x-banner title="Antrean kurasi" photo="sesi" sub="Meja kurator" :crumbs="['Kurasi' => null]" />
<div class="g-page bg-kurator">
<section class="mx-auto max-w-7xl px-6 py-6">
    @if ($pending->isEmpty())<p class="g-card g-muted mt-6">Tidak ada karya yang menunggu.</p>@endif
    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        @foreach ($pending as $a)
            <div class="g-card flex gap-5">
                <div class="g-arch aspect-[4/5] w-36 shrink-0"><x-art :artwork="$a" /></div>
                <div class="flex-1">
                    <h3 class="g-title text-xl">{{ $a->title }}</h3>
                    <p class="g-muted text-sm">{{ $a->artist->name }} · {{ $a->medium }}, {{ $a->year }} · {{ $a->dimensions }}</p>
                    <p class="mt-1 text-sm">Awal <b>@rp($a->starting_price)</b> · Cadangan <b>@rp($a->reserve_price)</b></p>
                    <p class="g-muted mt-2 text-sm">{{ $a->description }}</p>
                    <button type="button" class="g-btn mt-2 ai-nilai" data-url="{{ route('ai.review', $a, false) }}">🤖 Nilai dengan AI</button>
                    <p class="mt-2 text-sm" style="white-space:pre-line" role="status"></p>
                    <form method="POST" action="{{ route('curator.decide', $a) }}" class="mt-3 space-y-2">@csrf
                        <textarea name="curator_note" rows="2" class="g-field w-full" placeholder="Catatan (wajib bila menolak)"></textarea>
                        <div class="flex gap-2"><button name="decision" value="approve" class="g-btn">Setujui</button><button name="decision" value="reject" class="g-btn g-btn-danger">Tolak</button></div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
    <h2 class="g-title mt-10 text-2xl">Disetujui, belum masuk lot</h2>
    <p class="g-muted text-sm">Masukkan ke sesi lewat halaman <a class="g-link" href="{{ route('curator.sessions') }}">Sesi lelang</a>.</p>
    <ul class="mt-3 text-sm">@foreach ($approved as $a)<li>{{ $a->title }} — {{ $a->artist->name }}</li>@endforeach</ul>
</section>
</div>
<script>
document.querySelectorAll('.ai-nilai').forEach((btn) => btn.addEventListener('click', async () => {
    const out = btn.nextElementSibling;
    btn.disabled = true; out.textContent = 'AI sedang menilai...';
    try {
        const res = await fetch(btn.dataset.url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });
        const d = await res.json();
        if (!res.ok) throw new Error(d.error || d.message);
        out.textContent = `Skor: ${d.score}/10\nFoto: ${d.photo}\nKecocokan: ${d.match}\nPerlu dicek: ${d.check}\n(Saran AI, keputusan tetap di kurator.)`;
        window.gaLog?.('🤖 Penilaian karya', out.textContent);
    } catch (err) { out.textContent = 'Gagal: ' + err.message; }
    btn.disabled = false;
}));
</script>
@endsection
