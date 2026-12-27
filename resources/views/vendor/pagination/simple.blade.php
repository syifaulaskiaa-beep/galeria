@if ($paginator->hasPages())
<nav class="g-pager" aria-label="Halaman">
    @if ($paginator->onFirstPage())
        <span class="g-pg g-off">Sebelumnya</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
    @endif
    <span class="g-muted">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
    @else
        <span class="g-pg g-off">Berikutnya</span>
    @endif
</nav>
@endif
