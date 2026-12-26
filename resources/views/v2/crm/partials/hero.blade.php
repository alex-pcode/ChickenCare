@php
    use Illuminate\Support\HtmlString;

    $thisMonth = $heroStats['thisMonthSales'];
    $lastMonth = $heroStats['lastMonthSales'];
    $params = [
        'count' => $thisMonth,
        'sales' => trans_choice('crm.hero.sale_word', $thisMonth),
        'month' => $heroStats['thisMonthName'],
    ];
    $status = match (true) {
        $thisMonth === 0 => 'no_sales',
        $thisMonth >= $lastMonth => 'strong_month',
        default => 'down_month',
    };
    $title = new HtmlString(
        '<span id="crmv2-hero-title" data-refresh>'
        .'<span class="d-none-mobile">'.e(__('crm.hero.'.$status.'_title')).'</span>'
        .'<span class="d-only-mobile">'.e(__('crm.hero.'.$status.'_short', $params)).'</span>'
        .'</span>'
    );
@endphp

{{-- Only the text and figures refresh, so the illustration doesn't replay its entrance --}}
<x-v2.panel :title="$title" image="images/cute-chicken-business.webp">
    <span id="crmv2-hero-status" data-refresh><span class="d-none-mobile">{{ __('crm.hero.'.$status.'_detail', $params) }}</span></span>
    <x-slot:band id="crmv2-hero-figures" data-refresh>
        <x-v2.comparison bare
            :title="__('crm.hero.comparison_title')"
            :before="['value' => $lastMonth, 'label' => __('crm.hero.last_month')]"
            :after="['value' => $thisMonth, 'label' => __('crm.hero.this_month')]" />
    </x-slot:band>
</x-v2.panel>
