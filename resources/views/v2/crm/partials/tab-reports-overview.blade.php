@php
    $hasData = $revenueOverview['totalSales'] > 0 || $recentSales->isNotEmpty() || collect($revenueTrend)->sum('revenue') > 0;
    // Month over year on the axis
    $lines = fn (array $labels) => array_map(fn (string $label) => explode(' ', $label), $labels);
    $trend = [
        'type' => 'line',
        'data' => ['labels' => $lines(array_column($revenueTrend, 'month')), 'datasets' => [['label' => __('crm.reports.revenue'), 'data' => array_column($revenueTrend, 'revenue'), 'fill' => true, 'tension' => 0.3, 'pointRadius' => 3, 'pointHoverRadius' => 6, 'cubicInterpolationMode' => 'monotone']]],
        'options' => ['plugins' => ['legend' => ['display' => false]], 'interaction' => ['mode' => 'index', 'intersect' => false], 'scales' => ['x' => ['ticks' => ['maxRotation' => 0, 'autoSkip' => true]], 'y' => ['beginAtZero' => true]]],
    ];
    $pipeline = [
        'type' => 'bar',
        'data' => ['labels' => $lines(array_column($productionPipeline['chart'], 'month')), 'datasets' => [
            ['label' => __('crm.reports.produced'), 'data' => array_column($productionPipeline['chart'], 'produced')],
            ['label' => __('crm.reports.sold'), 'data' => array_column($productionPipeline['chart'], 'sold')],
        ]],
        'options' => ['plugins' => ['legend' => ['position' => 'bottom']], 'interaction' => ['mode' => 'index', 'intersect' => false], 'datasets' => ['bar' => ['maxBarThickness' => 22, 'categoryPercentage' => 0.7]], 'scales' => ['x' => ['ticks' => ['maxRotation' => 0, 'autoSkip' => true]], 'y' => ['beginAtZero' => true]]],
    ];
    $topMax = max(0.01, collect($customerAnalytics['topCustomers'])->max('revenue') ?? 0);
    $paid = $customerAnalytics['paidEggs'];
    $free = $customerAnalytics['freeEggs'];
    $donut = ['type' => 'doughnut', 'data' => ['labels' => [__('crm.reports.paid'), __('crm.reports.free_label')], 'datasets' => [['data' => [$paid, $free]]]],
        'options' => ['cutout' => '62%', 'plugins' => ['legend' => ['display' => false]]]];
@endphp

<div id="crm-reports-overview-wrapper" class="crmr-overview"
     x-data="{ custom: {{ $period === 'custom' ? 'true' : 'false' }} }">
    {{-- Reloads the report after a change. On its own, so the tabs are not inside an element with a target. --}}
    <div hidden hx-get="{{ route('app.crm.reports', array_filter(['view' => 'overview', 'period' => $period, 'from' => $from, 'to' => $to])) }}"
         hx-trigger="crm:changed from:body" hx-target="#crm-reports-content" hx-swap="innerHTML"></div>

    <x-v2.panel class="crmr-panel" :title="__('crm.reports.revenue_overview')">
        <x-slot:action>
            <select id="crm-period" class="v2-input v2-input--select crmr-period" aria-label="{{ __('crm.reports.revenue_overview') }}"
                    hx-target="#crm-reports-content" hx-swap="innerHTML" hx-sync="this:queue last"
                    x-on:change="
                        custom = $el.value === 'custom';
                        if (! custom) htmx.ajax('GET', '{{ route('app.crm.reports', ['view' => 'overview']) }}&period=' + $el.value, { source: $el, target: '#crm-reports-content', swap: 'innerHTML' });
                    ">
                @foreach (['all', 'month', 'year', 'custom'] as $option)
                    <option value="{{ $option }}" @selected($period === $option)>{{ __('savings.periods.'.$option) }}</option>
                @endforeach
            </select>
            <div class="crmr-range" x-show="custom" x-cloak>
                @foreach (['from' => [__('crm.reports.period_start'), $from], 'to' => [__('crm.reports.period_end'), $to]] as $field => [$label, $date])
                    <label>{{ $label }}
                        <input type="date" id="crm-{{ $field }}" class="v2-input" value="{{ $date }}"
                               hx-get="{{ route('app.crm.reports') }}" hx-trigger="change" hx-sync="this:queue last"
                               hx-target="#crm-reports-content" hx-swap="innerHTML"
                               hx-vals='js:{view:"overview",period:"custom",from:document.getElementById("crm-from").value,to:document.getElementById("crm-to").value}'>
                    </label>
                @endforeach
            </div>
        </x-slot:action>
        @if ($hasData)
            <x-slot:facts>
                <x-v2.panel.fact :label="__('crm.reports.revenue')" :value="'$'.$revenueOverview['totalRevenue']" />
                <x-v2.panel.fact :label="__('crm.reports.sales')" :value="$revenueOverview['totalSales']" :note="__('crm.reports.transactions')" />
                <x-v2.panel.fact :label="__('crm.reports.eggs_sold')" :value="$revenueOverview['totalEggsSold']" :note="$revenueOverview['freeEggs'].' '.__('crm.reports.free')" />
                <x-v2.panel.fact :label="__('crm.reports.avg_sale')" :value="'$'.$revenueOverview['avgSaleValue']" :note="__('crm.reports.per_transaction')" />
            </x-slot:facts>
        @endif
    </x-v2.panel>

    @include('crm.partials.reports-nav', ['current' => 'overview'])

    @if (! $hasData)
        <x-v2.card>
            <x-v2.empty :title="__('crm.reports.empty_title')" :description="__('crm.reports.empty_description')" image="images/v2/hen-shrug-sm.webp" />
        </x-v2.card>
    @else
        <div class="crmr-charts">
            <x-v2.card class="crmr-chartcard" :title="__('crm.reports.revenue_trend')">
                <div class="crmr-chart">
                    <canvas id="crm-revenue-trend" role="img" aria-label="{{ __('crm.reports.revenue_trend_aria') }}" data-v2-chart="{{ json_encode($trend) }}" data-v2-chart-format="currency"></canvas>
                </div>
            </x-v2.card>

            <x-v2.card class="crmr-chartcard" :title="__('crm.reports.production_vs_sales')">
                <dl class="v2-figures crmr-figures">
                    <x-v2.figure :label="__('crm.reports.produced')" :value="$productionPipeline['thisMonthProduced']" :unit="__('crm.reports.this_month')" />
                    <x-v2.figure :label="__('crm.reports.sold')" :value="$productionPipeline['thisMonthSold']" :unit="__('crm.reports.this_month')" />
                    <x-v2.figure :label="__('crm.reports.sell_through')" :value="$productionPipeline['sellThroughRate'].'%'" :unit="__('crm.reports.of_production')" />
                </dl>
                <h3 class="crmr-subtitle">{{ __('crm.reports.monthly_produced_vs_sold') }}</h3>
                <div class="crmr-chart">
                    <canvas id="crm-pipeline-chart" role="img" aria-label="{{ __('crm.reports.monthly_produced_vs_sold_aria') }}" data-v2-chart="{{ json_encode($pipeline) }}"></canvas>
                </div>
            </x-v2.card>
        </div>

        <h2 class="v2-title crmr-heading">{{ __('crm.reports.customer_analytics') }}</h2>
        <div class="crmr-grid">
            <x-v2.card :title="__('crm.reports.top_customers')">
                @if (empty($customerAnalytics['topCustomers']))
                    <p class="v2-muted">{{ __('crm.reports.no_sales_data') }}</p>
                @else
                    <ol class="crmr-list">
                        @foreach ($customerAnalytics['topCustomers'] as $i => $top)
                            <li class="crmr-top">
                                <span class="crmr-name" title="{{ $top['name'] }}">{{ $i + 1 }}. {{ $top['name'] }}</span>
                                <span class="crmr-top__meta">{{ __('crm.reports.sales_count', ['count' => $top['transactions']]) }}</span>
                                <span class="crmr-top__amount">${{ number_format($top['revenue'], 2) }}</span>
                                <span class="crmr-bar" aria-hidden="true"><span style="width: {{ max(1, $top['revenue'] / $topMax * 100) }}%"></span></span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-v2.card>

            <x-v2.card class="crmr-fill" :title="__('crm.reports.paid_vs_free')">
                @if ($paid + $free === 0)
                    <p class="v2-muted">{{ __('crm.reports.no_egg_sales_data') }}</p>
                @else
                    <div class="crmr-donut">
                        <div class="crmr-donut__chart">
                            <canvas id="crm-paid-free-pie" role="img" aria-label="{{ __('crm.reports.paid_vs_free_aria') }}" data-v2-chart="{{ json_encode($donut) }}"></canvas>
                        </div>
                        <ul class="crmr-legend">
                            <li><i style="background: var(--eggs)"></i>{{ __('crm.reports.paid') }} <strong>{{ $paid }}</strong></li>
                            <li><i style="background: var(--spent)"></i>{{ __('crm.reports.free_label') }} <strong>{{ $free }}</strong></li>
                        </ul>
                    </div>
                @endif
            </x-v2.card>

            <x-v2.card class="crmr-fill" :title="__('crm.reports.purchase_frequency')">
                @if (empty($customerAnalytics['purchaseFrequency']))
                    <p class="v2-muted crmr-note-fill">{{ __('crm.reports.purchase_frequency_empty') }}</p>
                @else
                    <ul class="crmr-list">
                        @foreach ($customerAnalytics['purchaseFrequency'] as $frequency)
                            <li class="crmr-row"><span class="crmr-name" title="{{ $frequency['name'] }}">{{ $frequency['name'] }}</span><strong>{{ __('crm.reports.every_days', ['count' => $frequency['avgDays']]) }}</strong></li>
                        @endforeach
                    </ul>
                @endif
            </x-v2.card>

            <x-v2.card class="crmr-fill" :title="__('crm.reports.inactive_customers')">
                @if (empty($customerAnalytics['inactiveCustomers']))
                    <p class="crmr-good crmr-note-fill">{{ __('crm.reports.all_customers_active') }}</p>
                @else
                    <ul class="crmr-list">
                        @foreach (array_slice($customerAnalytics['inactiveCustomers'], 0, 5) as $inactive)
                            <li class="crmr-row"><span class="crmr-name" title="{{ $inactive['name'] }}">{{ $inactive['name'] }}</span><x-v2.badge tone="warn">{{ __('crm.reports.needs_follow_up') }}</x-v2.badge></li>
                        @endforeach
                    </ul>
                    @if (count($customerAnalytics['inactiveCustomers']) > 5)
                        <p class="v2-muted crmr-more">{{ __('crm.reports.more_count', ['count' => count($customerAnalytics['inactiveCustomers']) - 5]) }}</p>
                    @endif
                @endif
            </x-v2.card>
        </div>

        <x-v2.card class="crmr-history" :title="__('crm.reports.sales_history')">
            @if ($recentSales->isEmpty())
                <x-v2.empty :title="__('crm.reports.no_sales_yet')" :description="__('crm.reports.no_sales_yet_description')" />
            @else
                <x-v2.table>
                    <x-slot:head>
                        <x-v2.table.th>{{ __('crm.reports.customer') }}</x-v2.table.th>
                        <x-v2.table.th>{{ __('crm.reports.date') }}</x-v2.table.th>
                        <x-v2.table.th>{{ __('crm.reports.eggs') }}</x-v2.table.th>
                        <x-v2.table.th :num="true">{{ __('crm.reports.amount') }}</x-v2.table.th>
                        <x-v2.table.th>{{ __('crm.reports.notes') }}</x-v2.table.th>
                    </x-slot:head>
                    @foreach ($recentSales as $sale)
                        @php($eggs = $sale['dozen_count'] * 12 + $sale['individual_count'])
                        <tr>
                            <x-v2.table.td kind="main">{{ $sale['customer_name'] === 'Walk-in / No Customer' ? __('ui_v2.crm.walk_in') : $sale['customer_name'] }}</x-v2.table.td>
                            <x-v2.table.td class="crmr-nowrap">{{ $sale['sale_date'] }}</x-v2.table.td>
                            <x-v2.table.td><strong>{{ $eggs }}</strong><span class="crmr-compact"> {{ mb_strtolower(__('crm.reports.eggs')) }}</span>@if ($eggs >= 12) <small>({{ __('ui_v2.crm.dozen_breakdown', ['dozen' => $sale['dozen_count'], 'individual' => $sale['individual_count']]) }})</small>@endif</x-v2.table.td>
                            <x-v2.table.td kind="num">@if ($sale['total_amount'] === 0.0)<x-v2.badge>{{ __('crm.reports.free_badge') }}</x-v2.badge>@else${{ number_format($sale['total_amount'], 2) }}@endif</x-v2.table.td>
                            <x-v2.table.td class="crmr-notes">{{ Str::limit($sale['notes'], 40) }}</x-v2.table.td>
                        </tr>
                    @endforeach
                </x-v2.table>
            @endif
        </x-v2.card>
    @endif
</div>
