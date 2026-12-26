@php($number = fn (float|int $value): string => \Illuminate\Support\Number::format($value, maxPrecision: 1, locale: app()->getLocale()))
<section class="dv2-panel dv2-compare" @if ($comparisons !== []) aria-labelledby="dv2-compare-title" @endif>
    @if ($comparisons !== [])
        <h2 class="dv2-title" id="dv2-compare-title">{{ __('dashboard_v2.compare.heading') }}</h2>
        @foreach ($comparisons as $comparison)
            @php($direction = match (true) {
                $comparison['difference'] === null => 'none',
                $comparison['difference'] > 0 => 'more',
                $comparison['difference'] < 0 => 'fewer',
                default => 'same',
            })
            <div class="dv2-stat">
                <p class="dv2-stat__label">{{ __('dashboard_v2.compare.'.$comparison['key']) }}</p>
                <p class="dv2-stat__value">
                    {{ $number($comparison['average']) }}
                    @if ($comparison['percent'] !== null)
                        <span @class([
                            'dv2-change',
                            'dv2-change--up' => $comparison['percent'] > 0,
                            'dv2-change--down' => $comparison['percent'] < 0,
                        ])><span aria-hidden="true">{{ $comparison['percent'] > 0 ? '↗' : ($comparison['percent'] < 0 ? '↘' : '→') }}</span> {{ ($comparison['percent'] > 0 ? '+' : ($comparison['percent'] < 0 ? '−' : '')).abs($comparison['percent']) }}%</span>
                    @endif
                </p>
                <p class="dv2-muted">{{ __('dashboard_v2.compare.'.$comparison['key'].'_'.$direction, ['amount' => $number(abs($comparison['difference'] ?? 0))]) }}</p>
            </div>
        @endforeach
    @endif

    <div class="dv2-stat">
        @if ($year['goal'] > 0)
            <p class="dv2-stat__label">{{ __('dashboard_v2.compare.goal', ['year' => $year['label']]) }}</p>
            <p class="dv2-stat__line">{{ __('dashboard_v2.compare.goal_progress', ['eggs' => $number($year['eggs']), 'goal' => $number($year['goal'])]) }}</p>
            <span class="dv2-meter" aria-hidden="true"><span style="width: {{ $year['percent'] }}%"></span></span>
            <p class="dv2-muted dv2-stat__split">
                <span>{{ $year['remaining'] > 0
                    ? trans_choice('dashboard_v2.compare.goal_left', $year['remaining'], ['count' => $number($year['remaining'])])
                    : __('dashboard_v2.compare.goal_reached') }}</span>
                <a class="dv2-link" href="{{ route('app.account.index', ['tab' => 'farm']) }}">{{ __('dashboard_v2.compare.change_goal') }}</a>
            </p>
        @else
            <p class="dv2-stat__label">{{ __('dashboard_v2.compare.year', ['year' => $year['label']]) }}</p>
            <p class="dv2-stat__value">{{ $number($year['eggs']) }}</p>
            <a class="dv2-link" href="{{ route('app.account.index', ['tab' => 'farm']) }}">{{ __('dashboard_v2.compare.set_goal') }}</a>
        @endif
    </div>
</section>
