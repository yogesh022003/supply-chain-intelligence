@if($page->hasPages())
<nav class="pager" aria-label="Pagination">
    @if($page->previousPageUrl()) <a class="button secondary" href="{{ $page->previousPageUrl() }}">‹ Previous</a> @endif
    <span>Page {{ $page->currentPage() }} of {{ $page->lastPage() }}</span>
    @if($page->nextPageUrl()) <a class="button secondary" href="{{ $page->nextPageUrl() }}">Next ›</a> @endif
</nav>
@endif
