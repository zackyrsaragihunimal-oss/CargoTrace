@if ($paginator->hasPages())
    <nav class="ct-page-nav" role="navigation" aria-label="{{ __('Pagination Navigation') }}">
        <div class="ct-page-summary">
            <span>{{ __('Showing') }}</span>
            @if ($paginator->firstItem())
                <strong>{{ $paginator->firstItem() }}</strong>
                <span>{{ __('to') }}</span>
                <strong>{{ $paginator->lastItem() }}</strong>
            @else
                <strong>{{ $paginator->count() }}</strong>
            @endif
            <span>{{ __('of') }}</span>
            <strong>{{ $paginator->total() }}</strong>
            <span>{{ __('results') }}</span>
        </div>

        <div class="ct-page-controls">
            @if ($paginator->onFirstPage())
                <span class="ct-page-btn is-disabled" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                    &lsaquo;
                </span>
            @else
                <a class="ct-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}">
                    &lsaquo;
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="ct-page-btn is-dots" aria-disabled="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="ct-page-btn is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="ct-page-btn" href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="ct-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}">
                    &rsaquo;
                </a>
            @else
                <span class="ct-page-btn is-disabled" aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                    &rsaquo;
                </span>
            @endif
        </div>
    </nav>
@endif
