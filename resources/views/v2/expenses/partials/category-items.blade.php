@php
    $selectedCategory = $selectedCategory ?? null;
    $total = $items->total();
@endphp

@if ($selectedCategory === null)
    <div class="xv2-drill">
        <p class="xv2-hint">{{ __('expenses.category_items.empty_selection') }}</p>
    </div>
@else
    <div class="xv2-drill" data-category="{{ $selectedCategory }}" @if ($total > 0) data-refresh-src="{{ $items->url($items->currentPage()) }}" @endif>
        <header class="v2-card__head">
            <div class="v2-card__heading">
                <h2 class="v2-title">{{ __('expenses.category_items.title', ['category' => $categoryLabel]) }}</h2>
                <p class="v2-muted">{{ trans_choice('expenses.category_items.subtitle', $total, ['count' => $total]) }}</p>
            </div>
        </header>

        @if ($total === 0)
            <p class="xv2-hint">{{ __('expenses.category_items.empty') }}</p>
        @elseif ($items->isEmpty())
            {{-- The last item on this page was deleted: show the last page there is --}}
            <div hx-get="{{ $items->url($items->lastPage()) }}" hx-trigger="load" hx-target="#category-items-panel" hx-swap="innerHTML"></div>
        @else
            <ul class="xv2-items">
                @foreach ($items as $item)
                    <li>
                        <span class="xv2-items__text">{{ $item->description }}</span>
                        <span class="xv2-items__date">{{ $item->date->translatedFormat('d. M Y.') }}</span>
                        <span class="xv2-items__amount">@usd($item->amount)</span>
                    </li>
                @endforeach
            </ul>

            <x-v2.pagination :paginator="$items" target="#category-items-panel" swap="innerHTML" :window="1" :label="__('expenses.category_items.pagination_aria_label')" />
        @endif
    </div>
@endif
