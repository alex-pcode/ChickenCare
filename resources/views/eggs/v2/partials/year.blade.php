<section class="dv2-panel ev2-year" aria-labelledby="ev2-year-title">
    <header class="ev2-calendar__head">
        <h2 class="dv2-title" id="ev2-year-title">{{ trans_choice('eggs_v2.year.heading', $year['eggs'], ['count' => $number($year['eggs']), 'year' => $year['label']]) }}</h2>
        <nav aria-label="{{ __('eggs_v2.year.change') }}">
            @if ($year['previous'])
                <a class="ev2-arrow" id="ev2-year-previous" aria-label="{{ __('eggs_v2.year.previous') }}" {{ $goTo(['view' => $year['previous']->format('Y-m')]) }}>
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
                </a>
            @endif
            @if ($year['next'])
                <a class="ev2-arrow" id="ev2-year-next" aria-label="{{ __('eggs_v2.year.next') }}" {{ $goTo(['view' => $year['next']->format('Y-m')]) }}>
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </a>
            @else
                <span class="ev2-arrow is-off" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 5 7 7-7 7"/></svg>
                </span>
            @endif
        </nav>
    </header>
    {{-- This year's is already above, as money saved --}}
    @unless ($year['isCurrent'])
        <p class="dv2-muted">{{ __('eggs_v2.year.value', ['amount' => \App\Support\Money::usd($year['value']), 'price' => \App\Support\Money::usd($year['price'])]) }}</p>
    @endunless

    <ol class="ev2-months">
        @foreach ($year['months'] as $item)
            @php($name = str($item['date']->translatedFormat('F'))->ucfirst())
            <li>
                @if ($item['isFuture'])
                    <span class="ev2-month is-future"><span class="ev2-month__plot"></span><span class="ev2-month__name">{{ str($item['date']->translatedFormat('M'))->ucfirst() }}</span></span>
                @else
                    <a @class(['ev2-month', 'is-selected' => $item['isSelected']])
                       aria-label="{{ trans_choice('dashboard_v2.week.day_logged', $item['eggs'], ['day' => $name]) }}"
                       @if ($item['isSelected']) aria-current="true" @endif
                       {{ $goTo(['view' => $item['date']->format('Y-m')]) }}>
                        <span class="ev2-month__plot">
                            <span class="ev2-month__bar" style="height: {{ $item['height'] }}%"><span class="ev2-month__eggs">{{ $number($item['eggs']) }}</span></span>
                        </span>
                        <span class="ev2-month__name">{{ str($item['date']->translatedFormat('M'))->ucfirst() }}</span>
                    </a>
                @endif
            </li>
        @endforeach
    </ol>

    @if ($year['goal'] > 0)
        {{-- The progress itself is beside the count, where it moves --}}
        <p class="ev2-goal">
            <strong>{{ __('eggs_v2.goal.set', ['year' => $year['label'], 'goal' => $number($year['goal'])]) }}</strong>
            <a class="dv2-link" href="{{ route('app.account.index', ['tab' => 'farm']) }}">{{ __('dashboard_v2.compare.change_goal') }}</a>
        </p>
    @elseif ($year['isCurrent'])
        <p class="ev2-goal"><a class="dv2-link" href="{{ route('app.account.index', ['tab' => 'farm']) }}">{{ __('dashboard_v2.compare.set_goal') }}</a></p>
    @endif
</section>
