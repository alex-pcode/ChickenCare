@php
    $chart = [
        'type' => 'bar',
        'data' => $stats['monthlyTrend'],
        'options' => [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => ['ticks' => ['maxRotation' => 0, 'autoSkip' => true, 'maxTicksLimit' => 12]],
                'y' => ['beginAtZero' => true, 'suggestedMax' => 100],
            ],
        ],
    ];
@endphp

<x-v2.card id="xv2-trend" class="xv2-chart" data-refresh :title="__('expenses.charts.monthly_trend.title')">
    <div class="xv2-chart__wrap">
        <canvas id="expense-monthly-trend" role="img" aria-label="{{ __('expenses.charts.monthly_trend.aria_label') }}"
            data-v2-chart="{{ json_encode($chart) }}" data-v2-chart-format="currency"></canvas>
    </div>
</x-v2.card>
