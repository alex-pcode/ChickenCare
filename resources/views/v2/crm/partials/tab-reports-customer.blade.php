<div id="crm-reports-customer-wrapper" class="crmr-overview">
    {{-- Reloads the report after a change. On its own, so the tabs are not inside an element with a target. --}}
    <div hidden hx-get="{{ route('app.crm.reports', array_filter(['view' => 'customer', 'customer_id' => $customerId])) }}"
         hx-trigger="crm:changed from:body" hx-target="#crm-reports-content" hx-swap="innerHTML"></div>

    @php
        $missing = ! empty($customerId) && ! ($customerReport['found'] ?? false);
    @endphp

    @if (empty($customerId) || $missing)
        <x-v2.panel class="crmr-panel crmr-pick" :title="__($missing ? 'crm.reports.customer_not_found' : 'crm.reports.select_customer_title')">
            {{ __($missing ? 'crm.reports.customer_not_found_description' : 'crm.reports.select_customer_description') }}
            <x-slot:action>@include('crm.partials.customer-picker')</x-slot:action>
        </x-v2.panel>

        @include('crm.partials.reports-nav', ['current' => 'customer'])
    @else
        @php
            $cr = $customerReport;
            $customer = $cr['customer'];
            $months = collect($cr['monthlyTrend']);
            $hasTrend = $months->filter(fn ($m) => $m['revenue'] > 0 || $m['eggs'] > 0)->count() >= 2;
            $hasEggs = $cr['totalEggs'] > 0;
            $title = new \Illuminate\Support\HtmlString('<span class="crmr-avatar" aria-hidden="true">'.e(mb_strtoupper(mb_substr($customer['name'], 0, 1))).'</span> '.e($customer['name']));
            $options = ['plugins' => ['legend' => ['display' => false]], 'interaction' => ['mode' => 'index', 'intersect' => false], 'datasets' => ['bar' => ['maxBarThickness' => 34]], 'scales' => ['x' => ['ticks' => ['maxRotation' => 0, 'autoSkip' => true]], 'y' => ['beginAtZero' => true]]];
            $bar = fn (string $key, string $label, int $slot = 0) => ['type' => 'bar', 'data' => ['labels' => $months->map(fn (array $m) => explode(' ', $m['month']))->all(), 'datasets' => [['label' => $label, 'data' => $months->pluck($key)->all(), 'slot' => $slot]]], 'options' => $options];
            $donut = ['type' => 'doughnut', 'data' => ['labels' => [__('crm.reports.paid'), __('crm.reports.free_label')], 'datasets' => [['data' => [$cr['paidEggs'], $cr['freeEggs']]]]],
                'options' => ['cutout' => '62%', 'plugins' => ['legend' => ['display' => false]]]];
            $recent = collect($cr['recentTransactions']);
        @endphp

        <x-v2.panel class="crmr-panel crmr-customer" :title="$title">
            <x-slot:action>@include('crm.partials.customer-picker')</x-slot:action>
            @if ($customer['phone'])
                {{ $customer['phone'] }}
            @endif
            @if ($cr['lastPurchase'])
                <p class="crmr-last">{{ __('crm.reports.last_purchase') }} <strong>{{ \Carbon\Carbon::parse($cr['lastPurchase'])->translatedFormat('d. M Y.') }}</strong></p>
            @endif
            <x-slot:facts>
                <x-v2.panel.fact :label="__('crm.reports.revenue')" :value="'$'.$cr['totalRevenue']" :note="__('crm.reports.total_spent')" />
                <x-v2.panel.fact :label="__('crm.reports.eggs_bought')" :value="$cr['totalEggs']" :note="$cr['freeEggs'].' '.__('crm.reports.free')" />
                <x-v2.panel.fact :label="Str::ucfirst(__('crm.reports.transactions'))" :value="$cr['transactionCount']" :note="$cr['avgDaysBetween'] !== null ? __('crm.reports.every_days', ['count' => $cr['avgDaysBetween']]) : __('crm.reports.single_purchase')" />
                <x-v2.panel.fact :label="__('crm.reports.avg_sale')" :value="'$'.$cr['avgSale']" :note="__('crm.reports.per_transaction')" />
            </x-slot:facts>
        </x-v2.panel>

        @include('crm.partials.reports-nav', ['current' => 'customer'])

        @if ($hasTrend || $hasEggs)
            <div @class(['crmr-duo', 'crmr-duo--both' => $hasTrend && $hasEggs])>
                @if ($hasTrend)
                    <x-v2.card :title="__('crm.reports.monthly_spending_trend')">
                        <div class="crmr-split">
                            <div><h3 class="crmr-subtitle">{{ __('crm.reports.revenue_dataset') }}</h3>
                            <div class="crmr-chart crmr-chart--small"><canvas id="crm-customer-trend" role="img" aria-label="{{ __('crm.reports.monthly_spending_trend_aria') }}" data-v2-chart="{{ json_encode($bar('revenue', __('crm.reports.revenue_dataset'))) }}" data-v2-chart-format="currency"></canvas></div></div>
                            <div><h3 class="crmr-subtitle">{{ __('crm.reports.eggs_dataset') }}</h3>
                            <div class="crmr-chart crmr-chart--small"><canvas id="crm-customer-trend-eggs" role="img" aria-label="{{ __('crm.reports.monthly_spending_trend_aria') }}" data-v2-chart="{{ json_encode($bar('eggs', __('crm.reports.eggs_dataset'), 1)) }}"></canvas></div></div>
                        </div>
                    </x-v2.card>
                @endif
                @if ($hasEggs)
                    <x-v2.card class="crmr-fill" :title="__('crm.reports.paid_vs_free')">
                        <div class="crmr-donut">
                            <div class="crmr-donut__chart"><canvas id="crm-customer-donut" role="img" aria-label="{{ __('crm.reports.paid_vs_free_donut_aria') }}" data-v2-chart="{{ json_encode($donut) }}"></canvas></div>
                            <ul class="crmr-legend">
                                <li><i style="background: var(--eggs)"></i>{{ __('crm.reports.paid_count', ['count' => $cr['paidEggs']]) }}</li>
                                <li><i style="background: var(--spent)"></i>{{ __('crm.reports.free_count', ['count' => $cr['freeEggs']]) }}</li>
                            </ul>
                        </div>
                    </x-v2.card>
                @endif
            </div>
        @endif

        <x-v2.card class="crmr-history" :title="__('crm.reports.recent_transactions')">
            @if ($recent->isEmpty())
                <p class="v2-muted">{{ __('crm.reports.no_transactions_yet') }}</p>
            @else
                <x-v2.table>
                    <x-slot:head>
                        <x-v2.table.th>{{ __('crm.reports.date') }}</x-v2.table.th>
                        <x-v2.table.th :num="true">{{ __('crm.reports.eggs') }}</x-v2.table.th>
                        <x-v2.table.th :num="true">{{ __('crm.reports.price') }}</x-v2.table.th>
                        <x-v2.table.th :num="true">{{ __('crm.reports.total') }}</x-v2.table.th>
                    </x-slot:head>
                    @foreach ($recent as $txn)
                        <tr>
                            <x-v2.table.td kind="main">{{ $txn['date'] }}@if ($txn['notes'])<small class="crmr-note">{{ $txn['notes'] }}</small>@endif</x-v2.table.td>
                            <x-v2.table.td class="crmr-right">{{ $txn['eggs'] }}<span class="crmr-compact"> {{ mb_strtolower(__('crm.reports.eggs')) }}</span></x-v2.table.td>
                            <x-v2.table.td class="crmr-right">@if ($txn['isFree'])<x-v2.badge>{{ __('crm.reports.free_label') }}</x-v2.badge>@else<span class="crmr-compact">{{ __('crm.reports.price') }} </span>${{ number_format($txn['pricePerEgg'], 2) }}@endif</x-v2.table.td>
                            <x-v2.table.td kind="num">{{ $txn['isFree'] ? '—' : '$'.number_format($txn['total'], 2) }}</x-v2.table.td>
                        </tr>
                    @endforeach
                    <tr class="crmr-totals">
                        <x-v2.table.td kind="main">{{ __('crm.reports.totals') }}</x-v2.table.td>
                        <x-v2.table.td class="crmr-right"><strong>{{ $recent->sum('eggs') }}</strong><span class="crmr-compact"> {{ mb_strtolower(__('crm.reports.eggs')) }}</span></x-v2.table.td>
                        <x-v2.table.td></x-v2.table.td>
                        <x-v2.table.td kind="num">${{ number_format($recent->sum('total'), 2) }}</x-v2.table.td>
                    </tr>
                </x-v2.table>
            @endif
        </x-v2.card>
    @endif
</div>
