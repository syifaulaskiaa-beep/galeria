@props(['artwork', 'class' => ''])
@php($cadangan = asset('images/lukisan/'.sprintf('%02d', (((int) ($artwork->id ?? 0)) % 20) + 1).'.jpg'))
<div {{ $attributes->merge(['class' => 'relative h-full w-full overflow-hidden '.$class]) }}>
    {{-- Karya tanpa foto memakai lukisan cadangan dari public/images/lukisan --}}
    <img src="{{ $artwork->image_path ? route('foto', $artwork->image_path) : $cadangan }}" alt="{{ $artwork->title }}" class="h-full w-full object-cover" loading="lazy">
</div>
