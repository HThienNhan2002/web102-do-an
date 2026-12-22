@if ($trang->hasPages())
    <div class="hang tc-phan-trang" role="navigation" aria-label="Phân trang">
        @if (!$trang->onFirstPage())
            <a rel="prev" href="{{ $trang->previousPageUrl() }}">← Trang trước</a>
        @endif
        <span>Trang {{ $trang->currentPage() }} / {{ $trang->lastPage() }}</span>
        @if ($trang->hasMorePages())
            <a rel="next" href="{{ $trang->nextPageUrl() }}">Trang sau →</a>
        @endif
    </div>
@endif
