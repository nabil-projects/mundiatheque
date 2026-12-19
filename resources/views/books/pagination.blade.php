@if ($paginator->hasPages())
    <nav class="catalogue-pages" aria-label="Pages du catalogue">
        @if ($paginator->isNotEmpty())
            <p class="muted">Livres {{ $paginator->firstItem() }} à {{ $paginator->lastItem() }} sur {{ $paginator->total() }}</p>
        @endif
        <div class="page-links">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true">‹ <span>Précédente</span></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Page précédente">‹ <span>Précédente</span></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span aria-hidden="true">…</span>
                @else
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Page suivante"><span>Suivante</span> ›</a>
            @else
                <span aria-disabled="true"><span>Suivante</span> ›</span>
            @endif
        </div>
    </nav>
@endif
