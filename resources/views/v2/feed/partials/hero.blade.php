@php
    use Illuminate\Support\HtmlString;

    $days = $daysSinceLastPurchase;
    $title = $days === null
        ? __('feed.hero.status.none_yet_title')
        : trans_choice('feed.hero.status.days_ago_title', $days, ['days' => $days]);
    $short = $days === null
        ? __('feed.hero.status.none_yet_short')
        : trans_choice('feed.hero.status.days_ago_short', $days, ['days' => $days]);
    $detail = $days === null
        ? __('ui_v2.feed.none_yet_detail')
        : __('feed.hero.status.days_ago_detail', ['date' => $lastPurchaseDate->translatedFormat(app()->getLocale() === 'sr' ? 'j. M Y' : 'M j, Y')]);
    // More than a week since the last purchase is marked by colour
    $heading = new HtmlString(
        '<span id="xf2-hero-title" data-refresh><span class="'.($days > 7 ? 'xf2-late' : '').'">'
        .'<span class="d-none-mobile">'.e($title).'</span>'
        .'<span class="d-only-mobile">'.e($short).'</span>'
        .'</span></span>'
    );
@endphp

{{-- Only the text refreshes, so the illustration doesn't replay its entrance --}}
<x-v2.panel :title="$heading" image="images/cute-chicken-having-dinner.webp" :alt="__('feed.hero.image_alt')" motion="bob">
    <span id="xf2-hero-status" data-refresh><span class="d-none-mobile">{{ $detail }}</span></span>
    <x-slot:band>
        <header class="xf2-analysis">
            <div>
                <h2 class="xf2-analysis__title">{{ __('feed.calculator.title') }}</h2>
                <p class="v2-muted">{{ __('feed.calculator.subtitle') }}</p>
            </div>
            @include('feed.partials.range')
        </header>

        <div class="xf2-stats" x-bind:aria-busy="loading">
            <p x-show="! loaded && loading" role="status">
                <span aria-hidden="true">…</span><span class="v2-sr">{{ __('feed.calculator.loading_aria') }}</span>
            </p>

            <div x-show="loaded && stats.feedCycles === 0" x-cloak role="status">
                <h3 class="xf2-stats__empty">{{ __('feed.calculator.empty_title') }}</h3>
                <p class="v2-muted">{{ __('feed.calculator.empty_description') }}</p>
            </div>

            <dl class="v2-figures" x-show="loaded && stats.feedCycles > 0" x-cloak>
                <x-v2.figure :label="__('feed.stats.monthly_cost_per_bird')">
                    <span id="xf2-stat-per-bird" x-text="'$' + Number(stats.monthlyCostPerBird).toFixed(2)"></span>
                </x-v2.figure>
                <x-v2.figure :label="__('feed.stats.total_purchased')">
                    <span id="xf2-stat-purchased" x-text="money(stats.totalPurchased)"></span>
                </x-v2.figure>
                <x-v2.figure :label="__('feed.stats.depleted_cost')">
                    <span id="xf2-stat-depleted" x-text="money(stats.depletedCost)"></span>
                </x-v2.figure>
                <x-v2.figure :label="__('feed.stats.feed_cycles')">
                    <span id="xf2-stat-cycles" x-text="stats.feedCycles"></span>
                </x-v2.figure>
            </dl>
        </div>
    </x-slot:band>
</x-v2.panel>
