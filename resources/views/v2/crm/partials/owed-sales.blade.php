@if ($owedCount > 0)
    <x-v2.card :title="__('dashboard_v2.overview.unpaid')" heading-id="crm-owed-title"
        :subtitle="\App\Support\Money::usd($owedAmount).' · '.trans_choice('dashboard_v2.money.unpaid_sales', $owedCount)">
        <x-v2.table>
            <x-slot:head>
                <x-v2.table.th>{{ __('ui_v2.crm.customer') }}</x-v2.table.th>
                <x-v2.table.th>{{ __('ui_v2.crm.date') }}</x-v2.table.th>
                <x-v2.table.th>{{ __('ui_v2.crm.eggs_amount') }}</x-v2.table.th>
                <x-v2.table.th :num="true">{{ __('ui_v2.crm.amount') }}</x-v2.table.th>
                <x-v2.table.th><span class="sr-only">{{ __('ui_v2.crm.actions') }}</span></x-v2.table.th>
            </x-slot:head>

            @foreach ($owedSales as $sale)
                @php($customer = $sale->customer_id ? $sale->customer->name : __('ui_v2.crm.walk_in'))
                @php($date = $sale->sale_date->translatedFormat('d. M Y.'))
                <tr id="crm-owed-{{ $sale->id }}">
                    <x-v2.table.td kind="main">{{ $customer }}</x-v2.table.td>
                    <x-v2.table.td class="crmv2-owed__date">{{ $date }}</x-v2.table.td>
                    <x-v2.table.td>{{ trans_choice('dashboard_v2.money.eggs', $sale->totalEggs()) }}</x-v2.table.td>
                    <x-v2.table.td kind="num">@usd($sale->total_amount)</x-v2.table.td>
                    <x-v2.table.td kind="actions">
                        <x-v2.button variant="quiet" size="small"
                            hx-patch="{{ route('app.sales.toggle-payment', ['sale' => $sale, 'paid' => 1]) }}"
                            hx-swap="none"
                            :aria-label="__('ui_v2.crm.mark_paid_aria', ['customer' => $customer, 'date' => $date])">{{ __('ui_v2.crm.mark_paid') }}</x-v2.button>
                    </x-v2.table.td>
                </tr>
            @endforeach
        </x-v2.table>

        @if ($owedCount > $owedSales->count())
            <p class="v2-muted">{{ __('ui_v2.crm.owed_more', ['count' => $owedCount - $owedSales->count()]) }}</p>
        @endif
    </x-v2.card>
@endif
