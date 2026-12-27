@php
    $monthName = fn (\Carbon\CarbonInterface $date): string => str($date->translatedFormat('F Y'))->ucfirst()->toString();
    $showsToday = $calendar['next'] === null && $day['isToday'];
    $compared = $calendar['range']
        ? __('eggs_v2.calendar.compared_range', ['count' => $calendar['range']])
        : __('eggs_v2.calendar.compared');
    $weeks = (int) ceil(($calendar['offset'] + count($calendar['cells'])) / 7);
    $tallest = max(1, collect($calendar['cells'])->max('total'));
    $cellLabel = function (array $cell) use ($day): string {
        $name = str($cell['date']->translatedFormat(__('dashboard_v2.dates.today')))->ucfirst();
        $label = $cell['total'] === null
            ? __('dashboard_v2.week.day_missing', ['day' => $name])
            : trans_choice('dashboard_v2.week.day_logged', $cell['total'], ['day' => $name]);

        return $cell['hasNote'] ? $label.', '.__('eggs_v2.calendar.has_note') : $label;
    };
@endphp

<section class="dv2-panel ev2-calendar" aria-labelledby="ev2-month-title">
    <div class="ev2-calendar__top">
        <header class="ev2-calendar__bar">
            <h2 class="dv2-title ev2-calendar__title" id="ev2-month-title">{{ __('eggs_v2.calendar.title') }}<span class="dv2-sr">, {{ $calendar['month'] ? $monthName($calendar['month']) : __('eggs_v2.calendar.ranges.'.$calendar['range']) }}</span></h2>
            <select class="ev2-view" id="ev2-view" name="view" aria-label="{{ __('eggs_v2.calendar.view') }}" autocomplete="off" data-chosen="{{ $calendar['view'] }}"
                    hx-get="{{ route('app.eggs.v2') }}" hx-target="#eggs-v2" hx-swap="outerHTML" hx-push-url="true">
                @foreach (\App\Services\EggsV2Service::RANGES as $range)
                    <option value="{{ $range }}" @selected($calendar['view'] === (string) $range)>{{ __('eggs_v2.calendar.ranges.'.$range) }}</option>
                @endforeach
                @foreach (collect($months)->groupBy('year') as $year => $choices)
                    <optgroup label="{{ $year }}">
                        @foreach ($choices as $choice)
                            <option value="{{ $choice->format('Y-m') }}" @selected($calendar['view'] === $choice->format('Y-m'))>{{ $monthName($choice) }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </header>
        @if ($calendar['logged'] > 0)
            <dl class="ev2-facts">
                <div>
                    <dt>{{ __('eggs_v2.calendar.eggs') }}</dt>
                    <dd>{{ $number($calendar['eggs']) }}</dd>
                    <dd class="ev2-facts__note">{{ trans_choice('eggs_v2.calendar.days_logged', $calendar['logged']) }}</dd>
                </div>
                <div>
                    <dt>{{ __('eggs_v2.calendar.average') }}</dt>
                    <dd>{{ $number($calendar['average']) }}</dd>
                    @if ($calendar['percent'] !== null)
                        <dd class="ev2-facts__note">
                            <span @class(['dv2-change', 'dv2-change--up' => $calendar['percent'] > 0, 'dv2-change--down' => $calendar['percent'] < 0])
                                  title="{{ $compared }}"><span aria-hidden="true">{{ $calendar['percent'] > 0 ? '↗' : ($calendar['percent'] < 0 ? '↘' : '→') }}</span> {{ ($calendar['percent'] > 0 ? '+' : ($calendar['percent'] < 0 ? '−' : '')).abs($calendar['percent']) }}%<span class="dv2-sr"> {{ $compared }}</span></span>
                        </dd>
                    @endif
                </div>
                @if ($calendar['best'])
                    <div>
                        <dt>{{ __('eggs_v2.calendar.best') }}</dt>
                        <dd>{{ $number($calendar['best']['total']) }}</dd>
                        <dd class="ev2-facts__note">{{ $calendar['best']['date']->translatedFormat(__('dashboard_v2.dates.short')) }}</dd>
                    </div>
                @endif
            </dl>
        @endif
        {{-- In every view, so the days below stay where they are --}}
        <div class="ev2-calendar__move">
            @if ($calendar['range'])
                <p class="dv2-muted">{{ collect($calendar['cells'])->pluck('date')->only([0, $calendar['range'] - 1])->map(fn ($date) => $date->translatedFormat(__('dashboard_v2.dates.short')))->implode(' – ') }}</p>
            @else
                @unless ($showsToday)
                    <a class="dv2-link" {{ $goTo(['view' => $today->format('Y-m')]) }}>{{ __('eggs_v2.calendar.today') }}</a>
                @endunless
                <nav aria-label="{{ __('eggs_v2.calendar.change_month') }}">
                    @if ($calendar['previous'])
                        <a class="ev2-arrow" id="ev2-month-previous" aria-label="{{ __('eggs_v2.calendar.previous') }}" {{ $goTo(['view' => $calendar['previous']->format('Y-m')]) }}>
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
                        </a>
                    @endif
                    @if ($calendar['next'])
                        <a class="ev2-arrow" id="ev2-month-next" aria-label="{{ __('eggs_v2.calendar.next') }}" {{ $goTo(['view' => $calendar['next']->format('Y-m')]) }}>
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                        </a>
                    @else
                        <span class="ev2-arrow is-off" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 5 7 7-7 7"/></svg>
                        </span>
                    @endif
                </nav>
            @endif
        </div>
    </div>

    <div @class(['ev2-grid', 'ev2-grid--week' => $calendar['range'] === 7, 'ev2-grid--long' => $weeks > 5])>
        @for ($weekday = 0; $weekday < 7; $weekday++)
            <span class="ev2-grid__weekday" aria-hidden="true">{{ str($calendar['weekStart']->copy()->addDays($weekday)->translatedFormat('D'))->ucfirst() }}</span>
        @endfor

        @foreach ($calendar['cells'] as $cell)
            @php($start = $loop->first ? 'grid-column-start: '.($calendar['offset'] + 1) : null)
            @if ($cell['isFuture'])
                <span class="ev2-cell is-future" @style([$start => $start])><span class="ev2-cell__number">{{ $cell['date']->day }}</span></span>
            @else
                <a @class([
                       'ev2-cell',
                       'is-selected' => $cell['isSelected'],
                       'is-today' => $cell['isToday'],
                       'is-new' => $justSaved && $cell['isSelected'],
                   ])
                   @style([$start => $start])
                   aria-label="{{ $cellLabel($cell) }}"
                   @if ($cell['isSelected']) aria-current="true" @endif
                   {{ $showDay($cell['date']) }}>
                    <span class="ev2-cell__number">{{ $cell['date']->day }}</span>
                    <span @class([
                        'ev2-shell',
                        'ev2-shell--'.$cell['level'] => $cell['level'] !== null,
                        'ev2-shell--missing' => $cell['isMissing'],
                        'ev2-shell--open' => $cell['total'] === null && ! $cell['isMissing'],
                    ])
                    @style(['height: '.round($cell['total'] / $tallest * 100, 1).'%' => $calendar['range'] === 7 && $cell['total'] > 0])>{{ $cell['total'] ?? '+' }}</span>
                    @if ($cell['hasNote'])
                        <span class="ev2-cell__note"></span>
                    @endif
                </a>
            @endif
        @endforeach
    </div>

    <footer class="ev2-calendar__foot dv2-muted">
        @if ($calendar['logged'] > 0)
            <p class="ev2-scale">
                <span>{{ __('eggs_v2.calendar.fewer') }}</span>
                @foreach (range(1, 5) as $level)
                    <i class="ev2-shell ev2-shell--{{ $level }}" aria-hidden="true"></i>
                @endforeach
                <span>{{ __('eggs_v2.calendar.more') }}</span>
            </p>
        @endif
        @if (collect($calendar['cells'])->contains('hasNote', true))
            <p class="ev2-key-note">{{ str(__('eggs_v2.calendar.has_note'))->ucfirst() }}</p>
        @endif

        @if ($calendar['month'] && $calendar['empty'] > 1)
            <details class="ev2-fill">
                <summary>{{ trans_choice('eggs_v2.fill.summary', $calendar['empty'], ['month' => str($calendar['month']->translatedFormat('F'))->ucfirst()]) }}</summary>
                <form method="POST" action="{{ route('app.eggs.v2.fill') }}" hx-post="{{ route('app.eggs.v2.fill') }}" hx-target="#eggs-v2" hx-swap="outerHTML" hx-disable="find .dv2-btn" hx-status:422="target:#ev2-fill-errors swap:innerHTML">
                    @csrf
                    <input type="hidden" name="month" value="{{ $calendar['view'] }}">
                    <input type="hidden" name="view" value="{{ $calendar['view'] }}">
                    <input type="hidden" name="day" value="{{ $day['date']->toDateString() }}">
                    <label for="ev2-fill-count">{{ __('eggs_v2.fill.count') }}</label>
                    <input class="ev2-input" id="ev2-fill-count" type="number" name="count" inputmode="numeric" min="0" max="1000" step="1" required
                           value="{{ $calendar['average'] > 0 ? (int) round($calendar['average']) : $day['usual'] }}">
                    <button type="submit" class="dv2-btn dv2-btn--small">{{ trans_choice('eggs_v2.fill.submit', $calendar['empty']) }}</button>
                    <div id="ev2-fill-errors" aria-live="assertive"></div>
                </form>
                <p>{{ __('eggs_v2.fill.note') }}</p>
            </details>
        @endif
    </footer>
</section>
