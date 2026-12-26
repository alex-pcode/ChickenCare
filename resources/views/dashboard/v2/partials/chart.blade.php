@php($number = fn (float|int $value): string => \Illuminate\Support\Number::format($value, maxPrecision: 1, locale: app()->getLocale()))
@php($average = $number($chart['summary']['average']))
<section class="dv2-panel" aria-labelledby="dv2-chart-title">
    @if ($chart['summary']['days'] === 0)
        <div class="dv2-empty">
            <img src="{{ asset('images/v2/hen-shrug-sm.webp') }}" alt="" height="240" loading="lazy">
            <div>
                <h2 class="dv2-title" id="dv2-chart-title">{{ __('dashboard_v2.chart.empty_heading') }}</h2>
                <p>{{ __('dashboard_v2.chart.empty_text') }}</p>
                <a class="dv2-link" href="{{ route('app.eggs.v2') }}">{{ __('dashboard_v2.chart.empty_link') }}</a>
            </div>
        </div>
    @else
        <header class="dv2-panel__head">
            <h2 class="dv2-title" id="dv2-chart-title">{{ trans_choice('dashboard_v2.chart.heading', $chart['summary']['eggs'], ['count' => $number($chart['summary']['eggs'])]) }}</h2>
            <p class="dv2-muted"><span class="dv2-key dv2-key--average">{{ __('dashboard_v2.chart.average', ['average' => $average]) }}</span></p>
        </header>

        <div class="dv2-plot" aria-hidden="true">
            @foreach ($chart['ticks'] as $tick)
                <span class="dv2-plot__tick" style="bottom: {{ $tick / max($chart['ticks']) * 100 }}%">{{ $tick }}</span>
            @endforeach
            <div class="dv2-plot__bars">
                @foreach ($chart['bars'] as $bar)
                    <span @class(['dv2-bar', 'dv2-bar--missing' => $bar['isMissing']])
                          data-tip="{{ $bar['total'] === null
                              ? __('dashboard_v2.chart.not_logged', ['day' => $bar['label']])
                              : trans_choice('dashboard_v2.chart.day_total', $bar['total'], ['day' => $bar['label']]) }}">
                        <span class="dv2-bar__fill" style="height: {{ $bar['height'] }}%"></span>
                    </span>
                @endforeach
                <span class="dv2-plot__average" style="bottom: {{ $chart['averageHeight'] }}%"></span>
            </div>
            <div class="dv2-plot__dates">
                @foreach ([0, 7, 14, 21] as $index)
                    <span style="left: {{ ($index + 0.5) / count($chart['bars']) * 100 }}%">{{ $chart['bars'][$index]['label'] }}</span>
                @endforeach
                <span class="is-last">{{ __('dashboard_v2.week.today') }}</span>
            </div>
        </div>

        <footer class="dv2-panel__foot dv2-muted">
            @if ($chart['missing'] > 0)
                <span class="dv2-key dv2-key--missing">{{ trans_choice('dashboard_v2.chart.missing', $chart['missing']) }}</span>
            @endif
            <span>{{ trans_choice('dashboard_v2.chart.lifetime', $lifetimeEggs, ['count' => $number($lifetimeEggs)]) }}</span>
        </footer>

        <div class="dv2-sr">
            <table>
                <caption>{{ __('dashboard_v2.chart.table_caption') }}</caption>
                <thead><tr><th scope="col">{{ __('dashboard_v2.chart.day') }}</th><th scope="col">{{ __('dashboard_v2.chart.eggs') }}</th></tr></thead>
                <tbody>
                    @foreach ($chart['bars'] as $bar)
                        <tr><th scope="row">{{ $bar['label'] }}</th><td>{{ $bar['total'] ?? '–' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
