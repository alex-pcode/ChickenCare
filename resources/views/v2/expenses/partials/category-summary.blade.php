@php($categories = collect($stats['breakdown'])->filter(fn ($c) => $c['total'] > 0)->values())

<x-v2.card id="xv2-categories" class="xv2-categories" data-refresh :title="__('expenses.summary.title')" :subtitle="__('expenses.summary.subtitle')">
    <x-slot:actions>
        <dl class="xv2-total">
            <dt>{{ __('expenses.summary.total') }}</dt>
            <dd>@usd($stats['grandTotal'])</dd>
        </dl>
    </x-slot:actions>

    @if ($categories->isEmpty())
        <x-v2.empty :title="__('expenses.summary.empty_title')" :description="__('expenses.summary.empty_description')" />
    @else
        {{-- Starts on whatever the panel beside it shows, so a refresh keeps the choice --}}
        <div class="xv2-cats" role="tablist" aria-label="{{ __('expenses.summary.categories_aria_label') }}"
            x-data="{ selected: document.querySelector('#category-items-panel [data-category]')?.dataset.category ?? @js($selectedCategory) }">
            @foreach ($categories as $cat)
                <a href="#" role="tab" class="xv2-cat"
                    aria-selected="{{ $cat['value'] === $selectedCategory ? 'true' : 'false' }}"
                    x-bind:aria-selected="selected === @js($cat['value']) ? 'true' : 'false'"
                    x-on:click.prevent="selected = @js($cat['value'])"
                    hx-get="{{ route('app.expenses.category-items', ['category' => $cat['value']]) }}"
                    hx-target="#category-items-panel"
                    hx-swap="innerHTML">
                    <span class="xv2-cat__name">{{ $cat['name'] }}</span>
                    <span class="xv2-cat__amount">@usd($cat['total'])</span>
                    <span class="xv2-cat__bar" aria-hidden="true"><span style="width: {{ max(1, $cat['total'] / $categories[0]['total'] * 100) }}%"></span></span>
                    <span class="xv2-cat__meta">{{ __('expenses.summary.percentage_of_total', ['percentage' => number_format($cat['percentage'], 1)]) }}</span>
                    <span class="xv2-cat__meta xv2-cat__count">{{ trans_choice('expenses.summary.transactions', $cat['transactionCount'], ['count' => $cat['transactionCount']]) }}</span>
                </a>
            @endforeach
        </div>
    @endif
</x-v2.card>
