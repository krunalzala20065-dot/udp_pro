@if ($paginator->hasPages())
    <div class="bp-pagination">
        <div style="font-size:12.5px;color:var(--bp-text-muted);">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }} entries
        </div>
        <div class="bp-page-links">
            @if ($paginator->onFirstPage())
                <span style="opacity:0.5;">‹ Prev</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}">‹ Prev</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span>{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="active-page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}">Next ›</a>
            @else
                <span style="opacity:0.5;">Next ›</span>
            @endif
        </div>
    </div>
@endif
