@extends('layouts.app')
@section('content')
<x-banner :back="route('artist.artworks.index')" back-label="Kembali ke karya saya" title="Ajukan karya" photo="seniman" sub="Studio seniman" :crumbs="['Karya saya' => route('artist.artworks.index'), 'Ajukan karya' => null]" />
<div class="g-page bg-seniman">
<section class="mx-auto max-w-2xl px-6 py-6">
    <form method="POST" action="{{ route('artist.artworks.store') }}" enctype="multipart/form-data" class="g-card mt-6 grid gap-4 sm:grid-cols-2">@csrf
        <div class="sm:col-span-2"><label class="g-label" for="title">Judul</label><input id="title" name="title" value="{{ old('title') }}" class="g-field w-full" required></div>
        <div><label class="g-label" for="medium">Medium</label><select id="medium" name="medium" class="g-field w-full">@foreach ($mediums as $m)<option @selected(old('medium') === $m)>{{ $m }}</option>@endforeach</select></div>
        <div><label class="g-label" for="year">Tahun</label><input id="year" name="year" type="number" value="{{ old('year', date('Y')) }}" class="g-field w-full" required></div>
        <div class="sm:col-span-2"><label class="g-label" for="dimensions">Ukuran (mis. 80 x 100 cm)</label><input id="dimensions" name="dimensions" value="{{ old('dimensions') }}" class="g-field w-full"></div>
        <div class="sm:col-span-2"><label class="g-label" for="description">Deskripsi</label><textarea id="description" name="description" rows="4" class="g-field w-full">{{ old('description') }}</textarea>
            <button type="button" id="fill-btn" class="g-btn" style="margin-top:.5rem">🪄 Isi form otomatis dari foto</button>
            <button type="button" id="ai-btn" class="g-btn" style="margin-top:.5rem">✨ Buat deskripsi dengan AI</button>
            <p id="ai-info" class="text-xs" style="margin-top:.25rem" role="status">Isi judul dan pilih foto dulu. Hasilnya bisa kamu edit.</p></div>
        <div><label class="g-label" for="starting_price">Harga awal (Rp)</label><input id="starting_price" name="starting_price" type="number" value="{{ old('starting_price') }}" class="g-field w-full" required></div>
        <div><label class="g-label" for="reserve_price">Harga cadangan (Rp)</label><input id="reserve_price" name="reserve_price" type="number" value="{{ old('reserve_price') }}" class="g-field w-full" required></div>
        <div class="sm:col-span-2"><label class="g-label" for="image">Foto karya (maks. 4 MB)</label><input id="image" name="image" type="file" accept="image/*" class="g-field w-full"></div>
        <div class="g-note-light sm:col-span-2 text-xs">Harga cadangan adalah batas terendah penjualan. Bila tawaran tertinggi di bawahnya, lot ditutup sebagai tidak terjual. Bagi hasil: 70% seniman, 25% galeri, 5% platform.</div>
        @if ($errors->any())
            <div id="galat" class="sm:col-span-2 rounded-xl border border-[#e7c1c4] bg-[#fff0f0] px-4 py-3 text-sm" role="alert" style="color:var(--g-maroon)">
                <b>Karya belum terkirim. Perbaiki dulu ya:</b>
                <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                <p class="mt-1">Pilih foto karya sekali lagi, karena browser mengosongkan kolom foto saat halaman dimuat ulang.</p>
            </div>
            <script>document.getElementById('galat')?.scrollIntoView({ block: 'center' });</script>
        @endif
        <div class="sm:col-span-2"><button class="g-btn">Kirim untuk dikurasi</button></div>
    </form>
</section>
</div>
<script>
document.getElementById('ai-btn').addEventListener('click', async (e) => {
    const el = (id) => document.getElementById(id), info = el('ai-info'), btn = e.currentTarget;
    if (!el('title').value.trim()) { info.textContent = 'Isi judul dulu ya.'; return; }
    btn.disabled = true; info.textContent = 'AI sedang menulis...';
    try {
        let photo = null;
        const file = el('image').files[0];
        if (file) {
            const img = await createImageBitmap(file);
            const k = Math.min(1, 768 / Math.max(img.width, img.height));
            const c = document.createElement('canvas');
            c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
            c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
            photo = c.toDataURL('image/jpeg', 0.8).split(',')[1];
        }
        const res = await fetch("{{ route('artist.artworks.ai', [], false) }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ title: el('title').value, medium: el('medium').value, photo })
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || data.message);
        el('description').value = data.description;
        window.gaLog?.('✨ Deskripsi: ' + el('title').value, data.description);
        info.textContent = 'Selesai. Periksa dan edit bila perlu.';
    } catch (err) {
        info.textContent = 'Gagal: ' + err.message;
    }
    btn.disabled = false;
});
document.getElementById('fill-btn').addEventListener('click', async (e) => {
    const el = (id) => document.getElementById(id), info = el('ai-info'), btn = e.currentTarget, file = el('image').files[0];
    if (!file) { info.textContent = 'Pilih foto karya dulu (di bagian Foto karya).'; return; }
    btn.disabled = true; info.textContent = 'AI sedang melihat foto...';
    try {
        const img = await createImageBitmap(file), k = Math.min(1, 768 / Math.max(img.width, img.height)), c = document.createElement('canvas');
        c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        const res = await fetch("{{ route('ai.autofill', [], false) }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ photo: c.toDataURL('image/jpeg', 0.8).split(',')[1] })
        });
        const d = await res.json();
        if (!res.ok) throw new Error(d.error || d.message);
        for (const [id, v] of [['title', d.title], ['medium', d.medium], ['description', d.description]]) if (el(id) && v) el(id).value = v;
        const price = document.querySelector('[name="starting_price"]');
        if (price && d.starting_price) price.value = d.starting_price;
        window.gaLog?.('🪄 Isi otomatis: ' + d.title, `${d.medium}\n${d.description}\nSaran harga: Rp ${d.starting_price}`);
        info.textContent = 'Terisi. Saran harga hanya perkiraan: ' + (d.reason || '') + ' Periksa sebelum mengirim.';
    } catch (err) { info.textContent = 'Gagal: ' + err.message; }
    btn.disabled = false;
});
</script>
@endsection
