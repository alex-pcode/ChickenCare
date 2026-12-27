{{-- About now, so these stay the same whatever day or month is chosen --}}
@php($percent = $figures['months']['percent'])
<ul class="dv2-facts ev2-figures" aria-label="{{ __('eggs_v2.figures.heading') }}">
    <li>
        <div>
            <span class="dv2-facts__label">{{ __('dashboard_v2.overview.month_eggs') }}</span>
            <span class="dv2-facts__value">{{ $number($figures['months']['current']) }}
                @if ($percent !== null)
                    <span @class(['dv2-change', 'dv2-change--up' => $percent > 0, 'dv2-change--down' => $percent < 0])><span aria-hidden="true">{{ $percent > 0 ? '↗' : ($percent < 0 ? '↘' : '→') }}</span> {{ ($percent > 0 ? '+' : ($percent < 0 ? '−' : '')).$number(abs($percent)) }}%</span>
                @endif
            </span>
            <span class="dv2-facts__note">{{ __('eggs_v2.figures.previous_month', ['eggs' => $number($figures['months']['previous']), 'day' => $figures['months']['comparedTo']]) }}</span>
        </div>
    </li>
    <li>
        <div>
            <span class="dv2-facts__label">{{ __('dashboard_v2.overview.year_eggs', ['year' => $figures['year']['label']]) }}</span>
            <span class="dv2-facts__value">{{ $number($figures['year']['eggs']) }}</span>
            <span class="dv2-facts__note">{{ __('dashboard_v2.overview.a_day', ['average' => $number($figures['year']['average'])]) }}</span>
        </div>
    </li>
    {{-- Hens are part of premium, so without them there is nothing to work it out from --}}
    @if ($figures['lay']['rate'] !== null || auth()->user()->isPremium())
        <li>
            <div>
                <span class="dv2-facts__label">{{ __('eggs_v2.figures.lay_rate') }}</span>
                <span class="dv2-facts__value">{{ $figures['lay']['rate'] === null ? '–' : $figures['lay']['rate'].'%' }}</span>
                @if ($figures['lay']['hens'] === 0)
                    <a class="dv2-link" href="{{ route('app.batches.index') }}">{{ __('eggs_v2.figures.lay_setup') }}</a>
                @endif
            </div>
        </li>
    @endif
    <li>
        <div>
            <span class="dv2-facts__label">{{ __('eggs_v2.figures.saved') }}</span>
            <span class="dv2-facts__value">{{ \App\Support\Money::usd($figures['saved']) }}</span>
        </div>
    </li>
</ul>
