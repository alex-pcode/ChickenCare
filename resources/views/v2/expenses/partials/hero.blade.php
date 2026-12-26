@php
    use Illuminate\Support\HtmlString;

    $thisMonth = $stats['monthOverMonth']['thisMonthTotal'] ?? 0;
    $lastMonth = $stats['monthOverMonth']['previousMonthTotal'] ?? 0;
    $costPerEgg = $stats['costPerEgg']['current']['perEgg'];
    $amount = ['amount' => number_format($thisMonth, 2)];
    $status = match (true) {
        $thisMonth == 0 => 'no_expenses',
        $thisMonth <= $lastMonth || $lastMonth == 0 => 'down',
        default => 'up',
    };
    $detail = $status === 'no_expenses'
        ? __('ui_v2.expenses.no_expenses_detail')
        : __('expenses.hero.status.'.$status.'_detail', $amount);
    $title = new HtmlString(
        '<span id="xv2-hero-title" data-refresh>'
        .'<span class="d-none-mobile">'.e(__('expenses.hero.status.'.$status.'_title')).'</span>'
        .'<span class="d-only-mobile">'.e(__('expenses.hero.status.'.$status.'_short', $amount)).'</span>'
        .'</span>'
    );
@endphp

{{-- Only the text and figures refresh, so the illustration doesn't replay its entrance --}}
<x-v2.panel :title="$title" image="images/chicken-coin.webp" :alt="__('expenses.hero.image_alt')" motion="wobble">
    <span id="xv2-hero-status" data-refresh><span class="d-none-mobile">{{ $detail }}</span></span>
    <x-slot:facts id="xv2-hero-figures" data-refresh>
        <x-v2.panel.fact :label="__('expenses.hero.comparison.this_month')" :value="\App\Support\Money::usd($thisMonth)">
            <x-slot:change><x-v2.change :before="$lastMonth" :after="$thisMonth" :up-is-good="false" /></x-slot:change>
        </x-v2.panel.fact>
        <x-v2.panel.fact :label="__('expenses.hero.comparison.last_month')" :value="\App\Support\Money::usd($lastMonth)" />
        <x-v2.panel.fact :label="__('ui_v2.expenses.all_time')" :value="\App\Support\Money::usd($stats['grandTotal'])" />
        <x-v2.panel.fact :label="__('expenses.stats.cost_per_egg')"
            :value="$costPerEgg === null ? '—' : '$'.number_format($costPerEgg, 3)"
            :note="__('expenses.stats.last_window', ['window' => $stats['costWindowMonths'].'M'])" />
    </x-slot:facts>
</x-v2.panel>
