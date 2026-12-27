@php
    $startup = $period->includesStartupCosts() ? __('savings.analysis.metrics.including_startup') : '';
    $profit = $analysis['profitPerEgg'];
    $isBusiness = $summary['isBusinessGoal'];
    // Five labels have no room for it: a business reads it once, in the title
    $title = $isBusiness ? __('savings.analysis.profitability').$startup : __('savings.analysis.cost');
    $startup = $isBusiness ? '' : $startup;
@endphp

<x-v2.card class="sv2-analysis" heading-id="savings-analysis-heading"
    :title="$title">
    <dl @class(['v2-figures sv2-figures', 'sv2-figures--business' => $isBusiness])>
        @if ($isBusiness)
            @if ($analysis['averagePrice'] !== null)
                <x-v2.figure :label="__('savings.analysis.metrics.average_price')">
                    ${{ number_format($analysis['averagePrice'], 3) }}
                    <a class="v2-link sv2-meta" href="{{ route('app.account.index', ['tab' => 'farm']) }}">{{ __('savings.analysis.metrics.your_price', ['price' => \App\Support\Money::usd($summary['eggPrice'])]) }}</a>
                </x-v2.figure>
            @else
                <div class="sv2-none">{{ __('savings.analysis.empty.no_sales') }}</div>
            @endif
        @endif

        @if ($analysis['hasCostData'])
            <x-v2.figure :label="__('savings.analysis.metrics.cost_per_egg').$startup"
                :value="$analysis['costPerEgg']" format="currency" :precision="3" />
            <x-v2.figure :label="__('savings.analysis.metrics.profit_per_egg').$startup"
                @class(['sv2-good' => $analysis['profitPositive'], 'sv2-bad' => ! $analysis['profitPositive']])>
                <span aria-hidden="true">{{ $analysis['profitPositive'] ? '↗' : '↘' }}</span>
                {{ (round($profit, 3) < 0 ? '−' : '').'$'.number_format(abs($profit), 3) }}
            </x-v2.figure>
        @else
            {{-- One message for the two figures that need eggs; v1 printed it twice --}}
            <div class="sv2-none">{{ __('savings.analysis.empty.no_egg_production') }}</div>
        @endif

        @if ($analysis['margin'] !== null)
            <x-v2.figure :label="__('savings.analysis.metrics.margin').$startup"
                @class(['sv2-good' => $analysis['margin'] >= 0, 'sv2-bad' => $analysis['margin'] < 0])>
                {{ (round($analysis['margin']) < 0 ? '−' : '').number_format(abs($analysis['margin'])) }}%
            </x-v2.figure>
        @endif

        @if ($analysis['hasBreakEvenData'])
            @php($covered = $analysis['eggsPastBreakEven'] >= 0)
            <x-v2.figure :label="__('savings.analysis.metrics.'.($covered ? 'eggs_after_costs' : 'eggs_left')).$startup" @class(['sv2-good' => $covered])>
                {{ number_format(abs($analysis['eggsPastBreakEven'])) }}
                <span class="v2-figure__unit">{{ __('savings.analysis.metrics.unit_eggs') }}</span>
                <span class="sv2-meta">{{ __('savings.analysis.metrics.'.($covered ? 'covered_at' : 'needed'), ['count' => number_format($analysis['eggsToBreakEven'])]) }}</span>
            </x-v2.figure>
        @else
            <div class="sv2-none">{{ __('savings.analysis.empty.insufficient_break_even') }}</div>
        @endif
    </dl>
</x-v2.card>
