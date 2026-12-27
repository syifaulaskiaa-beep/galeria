@extends('layouts.app')
@section('content')
<section class="relative overflow-hidden border-b border-[#e8d7ca] bg-gradient-to-br from-[#f2e2d4] via-[#fbf3eb] to-[#ead6c4]">
    <div class="absolute -right-12 -top-24 h-64 w-64 rounded-full border border-[#bd9252]/30"></div>
    <div class="mx-auto max-w-7xl px-5 py-12 sm:px-6 lg:px-8">
        <p class="section-kicker">Jelajahi Galeria</p><h1 class="mt-2 text-4xl font-bold text-wine sm:text-5xl">Katalog Lukisan</h1><p class="mt-3 max-w-2xl text-sm leading-6 text-muted sm:text-base">Jelajahi koleksi karya seni dari para seniman berbakat. Gunakan filter untuk menemukan karya yang sesuai dengan seleramu.</p>
        <div class="mt-5 flex items-center gap-2 text-xs text-muted"><a href="{{ route('home') }}" class="hover:text-wine">Beranda</a><span>›</span><span class="font-semibold text-wine">Katalog</span></div>
    </div>
</section>
<section class="mx-auto max-w-7xl px-5 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 rounded-2xl border border-line bg-white p-4 shadow-[0_8px_24px_rgba(79,43,31,.06)] sm:p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><p class="section-kicker">Temukan karya</p><h2 class="mt-1 font-display text-2xl font-bold">Jelajahi koleksi seni</h2></div><span class="rounded-full bg-[#f7eee6] px-4 py-2 text-xs font-semibold text-wine">Filter katalog</span></div>
        <form method="GET" class="grid gap-3 sm:grid-cols-2">
            <label><span class="label">Medium karya</span><select name="medium" class="field" onchange="this.form.submit()"><option value="">Semua medium</option>@foreach ($mediums as $m)<option @selected(request('medium') === $m)>{{ $m }}</option>@endforeach</select></label>
            <label><span class="label">Status lot</span><select name="status" class="field" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (['open' => 'Berlangsung', 'pending' => 'Terjadwal', 'sold' => 'Terjual', 'unsold' => 'Tidak terjual'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></label>
        </form>
    </div>
    @if ($lots->isEmpty())<p class="card text-center text-muted">Tidak ada lot yang cocok dengan filter ini.</p>@endif
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">@foreach ($lots as $lot)<x-lot-card :lot="$lot" />@endforeach</div>
    <div class="mt-9">{{ $lots->links() }}</div>
</section>
@endsection
