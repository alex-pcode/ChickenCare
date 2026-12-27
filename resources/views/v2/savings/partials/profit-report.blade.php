{{-- Businesses only: when the profit came, what it was spent on, and where the eggs went --}}
@php
    $money = fn (float $value): string => (round($value, 2) < 0 ? '−' : '').'$'.number_format(abs($value), 2);
    $percent = fn (float $value): string => ($value > 0 && $value < 1 ? '<1' : number_format($value)).'%';
    $months = collect($report['monthly']);
    $costs = $report['costs'];
    $eggs = $report['eggs'];
    $chart = [
        'type' => 'bar',
        'data' => [
            'labels' => $months->map(fn (array $item) => [$item['month']->translatedFormat('M'), $item['month']->format('Y')])->all(),
            'datasets' => [
                ['label' => __('savings.monthly.earned'), 'data' => $months->pluck('earned')->all(), 'order' => 1],
                ['label' => __('savings.monthly.spent'), 'data' => $months->pluck('spent')->all(), 'order' => 1],
                ['type' => 'line', 'label' => __('savings.monthly.profit'), 'data' => $months->pluck('profit')->all(), 'order' => 0, 'fill' => false, 'tension' => 0.3, 'cubicInterpolationMode' => 'monotone', 'pointRadius' => 3, 'pointHoverRadius' => 6],
            ],
        ],
        'options' => [
            'plugins' => ['legend' => ['position' => 'bottom']],
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'datasets' => ['bar' => ['maxBarThickness' => 22, 'categoryPercentage' => 0.7]],
            'scales' => ['x' => ['ticks' => ['maxRotation' => 0, 'autoSkip' => true]], 'y' => ['beginAtZero' => true]],
        ],
    ];
@endphp

<div @class(['sv2-report', 'sv2-duo' => $months->count() > 1])>
    {{-- One month alone has nothing to be compared with, and its figures are above --}}
    @if ($months->count() > 1)
        <x-v2.card class="sv2-chartcard" heading-id="savings-monthly-heading" :title="__('savings.monthly.title')"
            :subtitle="$months->first()['month']->translatedFormat('M Y').' – '.$months->last()['month']->translatedFormat('M Y')">
            <div class="sv2-chart">
                <canvas id="savings-monthly-chart" role="img" aria-label="{{ __('savings.monthly.aria') }}" data-v2-chart="{{ json_encode($chart) }}" data-v2-chart-format="currency"></canvas>
            </div>
            <div class="v2-sr"><table>
                <caption>{{ __('savings.monthly.aria') }}</caption>
                <tr><td></td><th scope="col">{{ __('savings.monthly.earned') }}</th><th scope="col">{{ __('savings.monthly.spent') }}</th><th scope="col">{{ __('savings.monthly.profit') }}</th></tr>
                @foreach ($months as $item)
                    <tr><th scope="row">{{ $item['month']->translatedFormat('F Y') }}</th><td>{{ $money($item['earned']) }}</td><td>{{ $money($item['spent']) }}</td><td>{{ $money($item['profit']) }}</td></tr>
                @endforeach
            </table></div>
        </x-v2.card>
    @endif

    <x-v2.card heading-id="savings-costs-heading" :title="__('savings.costs.title')"
        :subtitle="$costs['rows'] ? __($costs['ofEarnings'] ? 'savings.costs.of_earned' : 'savings.costs.of_spent') : null">
        @if ($costs['rows'])
            <ul class="sv2-shares">
                @foreach ($costs['rows'] as $row)
                    <li class="sv2-share">
                        <span>{{ $row['label'] }}</span>
                        <span class="sv2-share__meta">{{ $money($row['total']) }}</span>
                        <strong>{{ $percent($row['share']) }}</strong>
                        <span class="sv2-share__bar" aria-hidden="true"><span style="width: {{ round(min(100, $row['share']), 1) }}%"></span></span>
                    </li>
                @endforeach
                @if ($costs['left'])
                    <li class="sv2-share sv2-share--left">
                        <span>{{ __('savings.costs.left') }}</span>
                        <span class="sv2-share__meta">{{ $money($costs['left']['total']) }}</span>
                        <strong>{{ $percent($costs['left']['share']) }}</strong>
                        <span class="sv2-share__bar" aria-hidden="true"><span style="width: {{ round($costs['left']['share'], 1) }}%"></span></span>
                    </li>
                @endif
            </ul>
        @else
            <p class="v2-muted">{{ __('savings.costs.none') }}</p>
        @endif
    </x-v2.card>
</div>

@if ($eggs)
    <x-v2.card class="sv2-report" heading-id="savings-eggs-heading" :title="__('savings.eggs.title')">
        <ul class="sv2-shares sv2-shares--across">
            @foreach (['sold', 'given', 'left'] as $part)
                <li class="sv2-share sv2-share--eggs">
                    <span>{{ __('savings.eggs.'.$part) }}</span>
                    <span class="sv2-share__meta">{{ number_format($eggs[$part]) }}</span>
                    <strong>{{ $percent($eggs[$part.'Share']) }}</strong>
                    <span class="sv2-share__bar" aria-hidden="true"><span style="width: {{ round($eggs[$part.'Share'], 1) }}%"></span></span>
                </li>
            @endforeach
        </ul>
    </x-v2.card>
@endif
