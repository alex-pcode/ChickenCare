@php
    $current = $costPerEgg['current']['perEgg'];
    $previous = $costPerEgg['previous']['perEgg'];
    $window = $costWindowMonths.'M';

    $emptyMessage = match (true) {
        $current === null && $previous === null => __('expenses.stats.empty.no_eggs_last_range', ['months' => $costWindowMonths * 2]),
        $current === null => __('expenses.stats.empty.no_eggs_last_window', ['window' => $window]),
        $previous === null => __('expenses.stats.empty.not_enough_history', ['window' => $window]),
        default => null,
    };
@endphp

<x-v2.comparison id="cost-per-egg-card" class="xv2-cost" data-refresh
    data-refresh-src="{{ route('app.expenses.cost-per-egg', ['window' => $costWindowMonths]) }}"
    format="currency" :precision="3" :up-is-good="false" :empty="$emptyMessage"
    :title="__('expenses.stats.cost_per_egg')"
    :before="['value' => $previous, 'label' => __('expenses.stats.previous_window', ['window' => $window])]"
    :after="['value' => $current, 'label' => __('expenses.stats.last_window', ['window' => $window])]">
    <x-slot:actions>
        <x-v2.segmented :label="__('expenses.stats.time_window')">
            @foreach ([3, 6, 12] as $months)
                <x-v2.segmented.item :active="$costWindowMonths === $months"
                    hx-get="{{ route('app.expenses.cost-per-egg', ['window' => $months]) }}"
                    hx-target="#cost-per-egg-card" hx-swap="outerHTML">{{ $months }}M</x-v2.segmented.item>
            @endforeach
        </x-v2.segmented>
    </x-slot:actions>
</x-v2.comparison>
