@props(['title', 'photo' => null, 'sub' => null, 'crumbs' => [], 'back' => null, 'backLabel' => 'Kembali ke katalog'])
<div class="g-banner {{ $photo ? 'ban-'.$photo : 'ban-polos' }}">
    <div class="mx-auto max-w-7xl px-6 relative">
        @if ($back)<a href="{{ $back }}" class="g-close" aria-label="{{ $backLabel }}" title="{{ $backLabel }}"><span aria-hidden="true">&times;</span><b>{{ $backLabel }}</b></a>@endif
        <h1 class="g-title">{{ $title }}</h1>
        <nav class="g-crumb" aria-label="Jejak halaman">
            <a href="{{ route('home') }}">Beranda</a>
            @foreach ($crumbs as $label => $url)
                &nbsp;›&nbsp; @if ($url)<a href="{{ $url }}">{{ $label }}</a>@else<span>{{ $label }}</span>@endif
            @endforeach
        </nav>
        @if ($sub)<p class="g-banner-sub">{{ $sub }}</p>@endif
    </div>
</div>
