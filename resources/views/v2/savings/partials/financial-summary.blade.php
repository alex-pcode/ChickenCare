@php
    $isBusinessGoal = $summary['isBusinessGoal'];
    $periodOptions = [
        'month' => __('savings.periods.month'),
        'year' => __('savings.periods.year'),
        'custom' => __('savings.periods.custom'),
        'all' => __('savings.periods.all'),
    ];
    $money = fn (float $value, int $precision = 2): string => (round($value, $precision) < 0 ? '−' : '').'$'.number_format(abs($value), $precision);

    $netPositive = $summary['netResult'] >= 0;
    $netKey = $isBusinessGoal ? 'net_profit' : 'net_savings';
    $gained = $isBusinessGoal ? 'earned' : 'saved';
@endphp

<x-v2.card class="sv2-summary" heading-id="savings-summary-heading"
    :title="$isBusinessGoal ? __('savings.summary.business_performance') : __('savings.summary.financial_summary')">
    <x-slot:actions>
        <x-v2.select name="period" :options="$periodOptions" :value="$period->key" :placeholder="false"
            class="sv2-period" aria-labelledby="savings-summary-heading"
            hx-get="{{ route('app.savings.index') }}"
            hx-target="#savings-financial-summary"
            hx-swap="innerHTML"
            hx-push-url="true"
            hx-include="[name='from'],[name='to']" />
    </x-slot:actions>

    @if ($period->key === 'custom')
        @include('savings.partials.custom-period')
    @endif

    <dl @class(['sv2-net', 'sv2-net--good' => $netPositive, 'sv2-net--bad' => ! $netPositive])>
        <dt>{{ __('savings.summary.cards.'.$netKey.'.title') }}</dt>
        <dd class="sv2-net__value">@if (round($summary['netResult'], 2) != 0)<span aria-hidden="true">{{ $netPositive ? '↗' : '↘' }}</span> @endif{{ $money($summary['netResult']) }}</dd>
        <dd class="sv2-net__label">{{ __('savings.summary.cards.'.$netKey.'.'.($netPositive ? 'positive' : 'negative')) }}</dd>
    </dl>

    <dl class="v2-figures sv2-figures">
        <x-v2.figure :label="__('savings.summary.cards.got.title')">
            {{ number_format($summary['totalEggs']) }}
            <span class="sv2-meta">{{ __('savings.summary.cards.got.label') }}</span>
        </x-v2.figure>
        <x-v2.figure :label="__('savings.summary.cards.'.$gained.'.title')">
            {{ $money($isBusinessGoal ? $summary['actualRevenue'] : $summary['eggValue']) }}
            <span class="sv2-meta">{{ __('savings.summary.cards.'.$gained.'.label') }}</span>
        </x-v2.figure>
        <x-v2.figure :label="__('savings.summary.cards.invested.title')">
            {{ $money($summary['totalExpenses']) }}
            <span class="sv2-meta">{{ __('savings.summary.cards.invested.label') }}</span>
        </x-v2.figure>
    </dl>
</x-v2.card>

@include('savings.partials.analysis')
