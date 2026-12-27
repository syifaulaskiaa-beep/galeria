@props(['lot'])
@php($a = $lot->artwork)
<a href="{{ route('lots.show', $lot) }}" class="lot-card group block">
    <div class="relative aspect-[4/3] overflow-hidden bg-sand">
        <x-art :artwork="$a" />
        <span class="chip absolute left-3 top-3 shadow-sm {{ $lot->status === 'open' ? 'bg-[#31513d] text-white' : 'bg-[#fff8ef] text-wine' }}">{{ ['open' => 'Berlangsung', 'pending' => 'Terjadwal', 'sold' => 'Terjual', 'unsold' => 'Tidak terjual'][$lot->status] }}</span>
        <span class="absolute right-3 top-3 rounded-full border border-white/70 bg-[#fffaf2]/90 px-3 py-1 text-[10px] font-bold text-ink backdrop-blur">Lot {{ $lot->lot_number }}</span>
    </div>
    <div class="p-4">
        <h3 class="text-lg font-bold leading-tight text-ink transition group-hover:text-wine">{{ $a->title }}</h3>
        <p class="mt-1 mb-4 text-xs text-muted">oleh {{ $a->artist->name }} · {{ $a->medium }}, {{ $a->year }}</p>
        <div class="flex items-end justify-between gap-2 border-t border-line pt-3">
            <div><div class="text-[10px] text-muted">{{ $lot->highest_bidder_id ? 'Tawaran tertinggi' : 'Tawaran awal' }}</div><b class="mt-0.5 block text-sm text-wine">@rp($lot->current_price ?: $lot->starting_price)</b></div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-wine text-sm text-white transition group-hover:scale-105 group-hover:bg-[#a06c3c]" aria-hidden="true">→</span>
        </div>
    </div>
</a>
