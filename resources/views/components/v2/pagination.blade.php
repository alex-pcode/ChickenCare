{{--
    Plain links by default. With `target`, htmx links (hx-get) that swap into it.
    `query` is appended to every page URL.
--}}
@props([
    'paginator',
    'target' => null,
    'swap' => 'outerHTML',
    'pushUrl' => false,
    'indicator' => null,
    'sync' => null,
    'query' => [],
    'window' => 2,
    'label' => null,
])

@if ($paginator->hasPages())
    @php
        $paginator->appends($query);
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = collect(range(1, $last))->filter(fn (int $page): bool => $page === 1 || $page === $last || abs($page - $current) <= $window);
        $link = function (string $url) use ($target, $swap, $pushUrl, $indicator, $sync): \Illuminate\Support\HtmlString {
            $attributes = $target === null
                ? ['href' => $url]
                : ['href' => '#', 'hx-get' => $url, 'hx-target' => $target, 'hx-swap' => $swap] + ($pushUrl ? ['hx-push-url' => 'true'] : [])
                    + ($indicator ? ['hx-indicator' => $indicator] : []) + ($sync ? ['hx-sync' => $sync] : []);

            return new \Illuminate\Support\HtmlString((string) new \Illuminate\View\ComponentAttributeBag(array_map('e', $attributes)));
        };
        $previousText = trim(__('pagination.previous'), '«» ');
        $nextText = trim(__('pagination.next'), '«» ');
    @endphp

    <nav {{ $attributes->class('v2-pagination') }} aria-label="{{ $label ?? __('ui_v2.pagination.label') }}">
        @if ($paginator->onFirstPage())
            <span class="v2-page is-off" aria-disabled="true">{{ $previousText }}</span>
        @else
            <a class="v2-page" rel="prev" {{ $link($paginator->previousPageUrl()) }}>{{ $previousText }}</a>
        @endif

        @php($seen = 0)
        @foreach ($pages as $page)
            @if ($seen && $page - $seen > 1)
                <span class="v2-page__gap" aria-hidden="true">…</span>
            @endif
            @if ($page === $current)
                <span class="v2-page is-current" aria-current="page">{{ $page }}</span>
            @else
                <a class="v2-page" aria-label="{{ __('ui_v2.pagination.page', ['page' => $page]) }}" {{ $link($paginator->url($page)) }}>{{ $page }}</a>
            @endif
            @php($seen = $page)
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="v2-page" rel="next" {{ $link($paginator->nextPageUrl()) }}>{{ $nextText }}</a>
        @else
            <span class="v2-page is-off" aria-disabled="true">{{ $nextText }}</span>
        @endif
    </nav>
@endif
