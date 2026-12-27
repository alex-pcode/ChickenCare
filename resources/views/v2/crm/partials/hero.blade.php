@php
    use Illuminate\Support\HtmlString;

    $thisMonth = $heroStats['thisMonthSales'];
    $lastMonth = $heroStats['lastMonthSales'];
    $params = ['month' => $heroStats['thisMonthName'], 'day' => $heroStats['comparedTo']];
    $status = $heroStats['status'];
    $words = $status === 'early' ? 'steady' : $status; // the same heading, another line under it
    $title = new HtmlString(
        '<span id="crmv2-hero-title" data-refresh>'
        .'<span class="d-none-mobile">'.e(trans_choice('crm.hero.'.$words.'_title', $thisMonth)).'</span>'
        .'<span class="d-only-mobile">'.e(trans_choice('crm.hero.'.$words.'_short', $thisMonth, $params)).'</span>'
        .'</span>'
    );
@endphp

{{-- Only the text and figures refresh, so the illustration doesn't replay its entrance --}}
<x-v2.panel :title="$title" image="images/cute-chicken-business.webp">
    <span id="crmv2-hero-status" data-refresh><span class="d-none-mobile">{{ trans_choice('crm.hero.'.$status.'_detail', $thisMonth, $params) }}</span></span>
    <x-slot:facts id="crmv2-hero-figures" data-refresh>
        <x-v2.panel.fact :label="__('ui_v2.crm.hero_this_month')" :value="$thisMonth">
            @if (! $heroStats['isEarly'])
                <x-slot:change><x-v2.change :before="$lastMonth" :after="$thisMonth" /></x-slot:change>
            @endif
        </x-v2.panel.fact>
        <x-v2.panel.fact :label="__('ui_v2.crm.hero_last_month', ['day' => $heroStats['comparedTo']])" :value="$lastMonth" />
        <x-v2.panel.fact :label="__('ui_v2.crm.hero_customers')" :value="$customers->count()" />
    </x-slot:facts>
</x-v2.panel>
