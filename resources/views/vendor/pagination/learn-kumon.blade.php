@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $start = max(1, $current - 2);
        $end = min($last, $current + 2);
    @endphp

    <nav class="lk-pagination" role="navigation" aria-label="Paginación">
        <p class="lk-pagination-summary">
            Mostrando
            <strong>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}</strong>
            de <strong>{{ $paginator->total() }}</strong> registros
        </p>

        <div class="lk-pagination-links">
            @if ($paginator->onFirstPage())
                <span class="lk-page-link is-disabled" aria-disabled="true" aria-label="Página anterior">‹</span>
            @else
                <a class="lk-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Página anterior">‹</a>
            @endif

            @if ($start > 1)
                <a class="lk-page-link" href="{{ $paginator->url(1) }}">1</a>
                @if ($start > 2)
                    <span class="lk-page-ellipsis" aria-hidden="true">…</span>
                @endif
            @endif

            @foreach ($paginator->getUrlRange($start, $end) as $page => $url)
                @if ($page === $current)
                    <span class="lk-page-link is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a class="lk-page-link" href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach

            @if ($end < $last)
                @if ($end < $last - 1)
                    <span class="lk-page-ellipsis" aria-hidden="true">…</span>
                @endif
                <a class="lk-page-link" href="{{ $paginator->url($last) }}">{{ $last }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="lk-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Página siguiente">›</a>
            @else
                <span class="lk-page-link is-disabled" aria-disabled="true" aria-label="Página siguiente">›</span>
            @endif
        </div>
    </nav>
@endif
