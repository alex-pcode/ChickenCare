@php($walkIn = fn (string $name): string => $name === 'Walk-in / No Customer' ? __('ui_v2.crm.walk_in') : $name)

{{-- In the results, so it follows the filter --}}
<p class="v2-muted">{{ __('ui_v2.crm.showing', ['from' => $report['from']->translatedFormat('d. M'), 'to' => $report['to']->translatedFormat('d. M Y.')]) }}</p>

@if ($report['summary']['sale_count'] === 0)
    <x-v2.card>
        <x-v2.empty :title="__('ui_v2.crm.report_empty_title')" :description="__('ui_v2.crm.report_empty_description')" image="images/v2/hen-shrug-sm.webp" />
    </x-v2.card>
@else
    <x-v2.figures :aria-label="__('ui_v2.crm.more_figures')">
        <x-v2.figure :label="__('ui_v2.crm.total_revenue')" :value="'$'.$report['summary']['total_revenue']" />
        <x-v2.figure :label="__('ui_v2.crm.total_sales')" :value="$report['summary']['sale_count']" />
        <x-v2.figure :label="__('ui_v2.crm.average_sale')" :value="'$'.$report['summary']['average_sale']" />
        <x-v2.figure :label="__('ui_v2.crm.unpaid')" :value="'$'.$report['summary']['unpaid_amount']"
            :class="$report['summary']['unpaid_amount'] !== '0.00' ? 'salesv2-owed' : ''" />
    </x-v2.figures>

    <x-v2.card :title="__('ui_v2.crm.by_customer')">
        <x-v2.table class="crmv2-rows" :caption="__('ui_v2.crm.by_customer_caption')">
            <x-slot:head>
                <x-v2.table.th>{{ __('ui_v2.crm.customer') }}</x-v2.table.th>
                <x-v2.table.th :num="true">{{ __('ui_v2.crm.sales_count_column') }}</x-v2.table.th>
                <x-v2.table.th :num="true">{{ __('ui_v2.crm.revenue') }}</x-v2.table.th>
                <x-v2.table.th :num="true">{{ __('ui_v2.crm.paid') }}</x-v2.table.th>
                <x-v2.table.th :num="true">{{ __('ui_v2.crm.unpaid') }}</x-v2.table.th>
            </x-slot:head>
            @foreach ($report['by_customer'] as $customer)
                <tr>
                    <x-v2.table.td kind="main">{{ $walkIn($customer['customer_name']) }}</x-v2.table.td>
                    <x-v2.table.td class="crmv2-right"><span class="crmv2-compact">{{ __('ui_v2.crm.sales_count_column') }}: </span>{{ $customer['sale_count'] }}</x-v2.table.td>
                    <x-v2.table.td kind="num">${{ $customer['total_revenue'] }}</x-v2.table.td>
                    <x-v2.table.td class="crmv2-right"><span class="crmv2-compact">{{ __('ui_v2.crm.paid') }}: </span>${{ $customer['paid_amount'] }}</x-v2.table.td>
                    <x-v2.table.td :class="'crmv2-right'.($customer['unpaid_amount'] !== '0.00' ? ' salesv2-owed' : '')"><span class="crmv2-compact">{{ __('ui_v2.crm.unpaid') }}: </span>${{ $customer['unpaid_amount'] }}</x-v2.table.td>
                </tr>
            @endforeach
        </x-v2.table>
    </x-v2.card>

    @foreach ([
        ['rows' => $report['by_week'], 'title' => 'weekly', 'column' => 'week', 'label' => 'week_label'],
        ['rows' => $report['by_month'], 'title' => 'monthly', 'column' => 'month', 'label' => 'month_label'],
    ] as $breakdown)
        @if ($breakdown['rows']->count() > 1)
            <x-v2.card :title="__('ui_v2.crm.'.$breakdown['title'])">
                <x-v2.table class="crmv2-rows" :caption="__('ui_v2.crm.'.$breakdown['title'].'_caption')">
                    <x-slot:head>
                        <x-v2.table.th>{{ __('ui_v2.crm.'.$breakdown['column']) }}</x-v2.table.th>
                        <x-v2.table.th :num="true">{{ __('ui_v2.crm.sales_count_column') }}</x-v2.table.th>
                        <x-v2.table.th :num="true">{{ __('ui_v2.crm.revenue') }}</x-v2.table.th>
                    </x-slot:head>
                    @foreach ($breakdown['rows'] as $row)
                        <tr>
                            <x-v2.table.td kind="main">{{ $row[$breakdown['label']] }}</x-v2.table.td>
                            <x-v2.table.td class="crmv2-right"><span class="crmv2-compact">{{ __('ui_v2.crm.sales_count_column') }}: </span>{{ $row['sale_count'] }}</x-v2.table.td>
                            <x-v2.table.td kind="num">${{ $row['total_revenue'] }}</x-v2.table.td>
                        </tr>
                    @endforeach
                </x-v2.table>
            </x-v2.card>
        @endif
    @endforeach
@endif
