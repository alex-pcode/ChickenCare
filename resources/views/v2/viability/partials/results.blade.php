@php($profit = $results['monthly_profit'])

<div class="vv2-server">
    <x-v2.figures :title="__('viability.results.title')">
        <x-v2.figure :label="__('viability.results.monthly_eggs_produced')" :value="$results['monthly_eggs']" format="number" />
        <x-v2.figure :label="__('viability.results.monthly_revenue')" :value="$results['monthly_revenue']" format="currency" />
        <x-v2.figure :label="__('viability.results.monthly_costs')" :value="$results['monthly_costs']" format="currency" />
        <x-v2.figure :label="__('viability.results.monthly_profit_loss')">
            {{ ($profit >= 0 ? '' : '-').'$'.number_format(abs($profit), 2) }}
            <span class="vv2-meta"><x-v2.badge :tone="$profit >= 0 ? 'up' : 'down'">
                <span aria-hidden="true">{{ $profit >= 0 ? '↗' : '↘' }}</span>
                {{ $profit >= 0 ? __('viability.results.profitable') : __('viability.results.loss') }}
            </x-v2.badge></span>
        </x-v2.figure>
        <x-v2.figure :label="__('viability.results.cost_per_egg')"
            :value="$results['cost_per_egg'] !== null ? '$'.number_format($results['cost_per_egg'], 4) : __('viability.results.not_available')" />
        <x-v2.figure :label="__('viability.results.profit_per_bird')"
            :value="$results['profit_per_bird'] !== null ? ($results['profit_per_bird'] < 0 ? '-' : '').'$'.number_format(abs($results['profit_per_bird']), 2).__('viability.results.per_month') : __('viability.results.not_available')" />
    </x-v2.figures>

    @if ($results['break_even_months'] !== null)
        <x-v2.card :title="__('viability.results.break_even_title')">
            <p><strong>{{ __('viability.results.break_even_in', ['count' => $results['break_even_months'], 'months' => trans_choice('viability.results.months', $results['break_even_months'])]) }}</strong></p>
            @if ($results['annual_roi_pct'] !== null)
                <p class="v2-muted">{{ __('viability.results.annual_roi', ['value' => $results['annual_roi_pct']]) }}</p>
            @endif
        </x-v2.card>
    @endif

    @if ($profit <= 0)
        <x-v2.banner type="error">
            <strong>{{ __('viability.results.not_viable_title') }}</strong>
            <div>{{ __('viability.results.not_viable_body') }}</div>
        </x-v2.banner>
    @endif
</div>
