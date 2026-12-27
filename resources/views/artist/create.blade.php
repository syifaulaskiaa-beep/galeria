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
        <div class="sm:col-span-2"><label class="g-label" for="description">Deskripsi</label><textarea id="description" name="description" rows="4" class="g-field w-full">{{ old('description') }}</textarea></div>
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
@endsection
