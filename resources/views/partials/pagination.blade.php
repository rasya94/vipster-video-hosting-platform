@if ($paginator->hasPages())
    <nav class="pager" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="btn-ghost disabled">Previous</span>
        @else
            <a class="btn-ghost" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
        @endif
        <span class="muted">Page {{ $paginator->currentPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="btn-ghost" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
        @else
            <span class="btn-ghost disabled">Next</span>
        @endif
    </nav>
@endif
