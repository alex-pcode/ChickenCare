{{--
    Plain (boosted) links by default. With `target`, htmx links that swap into it. Give it for a
    pager inside a region: htmx 4 does not pass the region's hx-target on to plain links.
--}}
@props(['paginator', 'window' => 2, 'target' => null, 'pushUrl' => false, 'sync' => null])

@php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $pages = collect(range(1, $last))
        ->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= $window)
        ->values();
    $htmx = fn (string $url): \Illuminate\View\ComponentAttributeBag => new \Illuminate\View\ComponentAttributeBag($target === null ? [] : array_map('e', array_filter([
        'hx-get' => $url,
        'hx-target' => $target,
        'hx-swap' => 'outerHTML',
        'hx-push-url' => $pushUrl ? 'true' : null,
        'hx-sync' => $sync,
    ])));
@endphp

@if($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        @if($paginator->onFirstPage())
            <span class="pagination__link pagination__link--disabled" aria-disabled="true">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" {{ $htmx($paginator->previousPageUrl()) }} class="pagination__link" rel="prev">Previous</a>
        @endif

        @php($prev = 0)
        @foreach($pages as $page)
            @if($prev && $page - $prev > 1)
                <span class="pagination__ellipsis" aria-hidden="true">…</span>
            @endif
            @if($page === $current)
                <span class="pagination__link pagination__link--active" aria-current="page">{{ $page }}</span>
            @else
                <a href="{{ $paginator->url($page) }}" {{ $htmx($paginator->url($page)) }} class="pagination__link" aria-label="Go to page {{ $page }}">{{ $page }}</a>
            @endif
            @php($prev = $page)
        @endforeach

        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" {{ $htmx($paginator->nextPageUrl()) }} class="pagination__link" rel="next">Next</a>
        @else
            <span class="pagination__link pagination__link--disabled" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
