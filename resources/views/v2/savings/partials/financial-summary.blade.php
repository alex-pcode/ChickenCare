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

<section class="v2-panel sv2-summary" aria-labelledby="savings-summary-heading">
    <div class="v2-panel__band">
        <header class="sv2-summary__head">
            <h2 class="v2-title" id="savings-summary-heading">{{ $isBusinessGoal ? __('savings.summary.business_performance') : __('savings.summary.financial_summary') }}</h2>
            <x-v2.select name="period" :options="$periodOptions" :value="$period->key" :placeholder="false"
                class="sv2-period" aria-labelledby="savings-summary-heading"
                hx-get="{{ route('app.savings.index') }}"
                hx-target="#savings-financial-summary"
                hx-swap="innerHTML"
                hx-push-url="true"
                hx-include="[name='from'],[name='to']" />
        </header>

        @if ($period->key === 'custom')
            @include('savings.partials.custom-period')
        @endif
    </div>

    <ul class="v2-panel__facts">
        <x-v2.panel.fact :label="__('savings.summary.cards.'.$netKey.'.title')" @class(['sv2-net', 'sv2-net--good' => $netPositive, 'sv2-net--bad' => ! $netPositive])
            :note="__('savings.summary.cards.'.$netKey.'.'.($netPositive ? 'positive' : 'negative'))">
            @if (round($summary['netResult'], 2) != 0)<span aria-hidden="true">{{ $netPositive ? '↗' : '↘' }}</span> @endif{{ $money($summary['netResult']) }}
        </x-v2.panel.fact>
        @if (($report['owed'] ?? 0) > 0)
            <x-v2.panel.fact :label="__('dashboard_v2.overview.unpaid')" :value="$money($report['owed'])" :href="route('app.crm.index').'#crm-owed'" />
        @endif
        <x-v2.panel.fact :label="__('savings.summary.cards.got.title')" :value="number_format($summary['totalEggs'])"
            :note="__('savings.summary.cards.got.label')" />
        <x-v2.panel.fact :label="__('savings.summary.cards.'.$gained.'.title')"
            :value="$money($isBusinessGoal ? $summary['actualRevenue'] : $summary['eggValue'])"
            :note="__('savings.summary.cards.'.$gained.'.label')" />
        <x-v2.panel.fact :label="__('savings.summary.cards.invested.title')" :value="$money($summary['totalExpenses'])"
            :note="__('savings.summary.cards.invested.label')" />
    </ul>
</section>

@include('savings.partials.analysis')

@if ($report)
    @include('savings.partials.profit-report')
@endif
