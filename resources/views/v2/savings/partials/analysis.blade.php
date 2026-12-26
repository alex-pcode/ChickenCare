@php
    $startup = $period->includesStartupCosts() ? __('savings.analysis.metrics.including_startup') : '';
    $profit = $analysis['profitPerEgg'];
@endphp

<x-v2.card class="sv2-analysis" heading-id="savings-analysis-heading"
    :title="$summary['isBusinessGoal'] ? __('savings.analysis.profitability') : __('savings.analysis.cost')">
    <dl class="v2-figures sv2-figures">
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

        @if ($analysis['hasBreakEvenData'])
            <x-v2.figure :label="__('savings.analysis.metrics.eggs_to_break_even').$startup"
                :value="$analysis['eggsToBreakEven']" format="number" :unit="__('savings.analysis.metrics.unit_eggs')" />
        @else
            <div class="sv2-none">{{ __('savings.analysis.empty.insufficient_break_even') }}</div>
        @endif
    </dl>
</x-v2.card>
