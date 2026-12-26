@if($paginator->hasPages())
<nav class="pager" aria-label="Pages">
    @if(! $paginator->onFirstPage())<a class="btn alt" href="{{ $paginator->previousPageUrl() }}">Previous</a>@endif
    <span class="muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
    @if($paginator->hasMorePages())<a class="btn alt" href="{{ $paginator->nextPageUrl() }}">Next</a>@endif
</nav>
@endif
