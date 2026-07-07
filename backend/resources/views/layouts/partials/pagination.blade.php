@php
    /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator */
@endphp
@if($paginator->hasPages())
    <div class="rb-pagination">
        <div class="rb-pagination-info">
            {{ __('portal.showing_results', [
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ]) }}
        </div>
        <div class="rb-pagination-links">
            {{-- Previous --}}
            @if($paginator->onFirstPage())
                <span class="is-disabled" aria-hidden="true">‹</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous">‹</a>
            @endif

            {{-- Numbered window --}}
            @foreach($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                @if($page == $paginator->currentPage())
                    <span class="is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach

            {{-- Next --}}
            @if($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next">›</a>
            @else
                <span class="is-disabled" aria-hidden="true">›</span>
            @endif
        </div>
    </div>
@endif
