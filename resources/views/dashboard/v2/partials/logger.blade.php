@php
    $today = $days[count($days) - 1];
    $missingDays = collect($days)->where('isMissing', true)->count();

    $dayTitle = function (array $day): string {
        $name = str($day['full'])->ucfirst();

        if ($day['total'] !== null) {
            return $day['isToday']
                ? trans_choice('dashboard_v2.logger.logged_today', $day['total'])
                : trans_choice('dashboard_v2.logger.logged_day', $day['total'], ['day' => $name]);
        }

        if (! $day['isToday']) {
            return __('dashboard_v2.logger.question_day', ['day' => $name]);
        }

        return __('dashboard_v2.logger.question');
    };

    $dayHint = fn (array $day): string => match (true) {
        $day['total'] !== null => __('dashboard_v2.logger.hint_logged'),
        ! $day['isToday'] => __('dashboard_v2.logger.hint_missing'),
        $lastEntry === null => __('dashboard_v2.logger.hint_first'),
        $usual !== null => __('dashboard_v2.logger.hint_usual', ['count' => $usual]),
        default => __('dashboard_v2.logger.hint_quiet', ['date' => $lastEntry->translatedFormat(__('dashboard_v2.dates.long'))]),
    };

    $loggerConfig = [
        'days' => array_map(fn (array $day): array => [
            'date' => $day['date'],
            'total' => $day['total'],
            'detailed' => $day['detailed'],
            'title' => $dayTitle($day),
            'hint' => $dayHint($day),
        ], $days),
        'text' => [
            'save' => explode('|', __('dashboard_v2.logger.save')),
            'change' => explode('|', __('dashboard_v2.logger.change')),
            'saved' => __('dashboard_v2.logger.saved'),
        ],
    ];
@endphp

<section class="dv2-logger" id="dv2-logger" aria-labelledby="dv2-logger-title" x-data="eggLogger(@js($loggerConfig))">
    <form class="dv2-logger__form"
          method="POST"
          action="{{ route('app.dashboard.v2.eggs') }}"
          hx-post="{{ route('app.dashboard.v2.eggs') }}"
          hx-target="#dashboard-v2"
          hx-swap="outerHTML"
          hx-disable="find .dv2-btn"
          hx-status:422="target:#dv2-logger-errors swap:innerHTML"
          data-offline-queue="eggs">
        @csrf
        <input type="hidden" name="date" value="{{ $today['date'] }}" :value="day.date">

        <header class="dv2-logger__head">
            <h2 class="dv2-title dv2-logger__title" id="dv2-logger-title" tabindex="-1" aria-live="polite"
                x-text="day.title" @if ($justSaved) x-init="$el.focus({ preventScroll: true })" @endif>{{ $dayTitle($today) }}</h2>
            <p class="dv2-logger__hint" x-text="day.hint">{{ $dayHint($today) }}</p>
        </header>

        <div class="dv2-logger__controls">
            @include('dashboard.v2.partials.quick-counts', ['usual' => $usual])
            <div class="dv2-stepper">
                <button type="button" class="dv2-stepper__btn" @click="set(count - 1)" :disabled="count <= day.detailed"
                        aria-label="{{ __('dashboard_v2.logger.fewer') }}">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/></svg>
                </button>
                <input class="dv2-stepper__count" type="number" name="count" inputmode="numeric" min="0" max="1000" step="1" required
                       value="{{ $today['total'] ?? 0 }}" aria-label="{{ __('dashboard_v2.logger.count_label') }}"
                       :value="count" @focus="$event.target.select()" @input="type($event.target.value)" @blur="set(count); $event.target.value = count">
                <button type="button" class="dv2-stepper__btn" @click="set(count + 1)" :disabled="count >= 1000"
                        aria-label="{{ __('dashboard_v2.logger.more') }}">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg>
                </button>
            </div>
            <button type="submit" @class(['dv2-btn', 'is-quiet' => ! $today['total']]) :class="{ 'is-quiet': count === 0 }" :disabled="!changed" x-text="buttonText">{{ trans_choice('dashboard_v2.logger.save', $today['total'] ?? 0) }}</button>
            <div id="dv2-logger-errors" aria-live="assertive"></div>
        </div>
    </form>

    <div class="dv2-week">
        <div class="dv2-week__head">
            <h3 class="dv2-week__title">{{ __('dashboard_v2.week.heading') }}</h3>
            @if ($lastEntry)
                <p>{{ trans_choice('dashboard_v2.week.missing', $missingDays) }}</p>
            @endif
            <a href="{{ route('app.eggs.v2') }}">{{ __('dashboard_v2.logger.older') }}</a>
        </div>
        <div class="dv2-week__days">
            @foreach ($days as $index => $day)
                <button type="button"
                        @class(['dv2-day', 'dv2-day--empty' => $day['total'] === null, 'is-new' => $justSaved && $day['date'] === ($savedDate ?? null)])
                        @click="select({{ $index }})"
                        :aria-pressed="(selected === {{ $index }}).toString()"
                        aria-pressed="{{ $day['isToday'] ? 'true' : 'false' }}"
                        aria-label="{{ $day['total'] === null
                            ? __('dashboard_v2.week.day_missing', ['day' => str($day['full'])->ucfirst()])
                            : trans_choice('dashboard_v2.week.day_logged', $day['total'], ['day' => str($day['full'])->ucfirst()]) }}">
                    <span class="dv2-day__name">{{ $day['isToday'] ? __('dashboard_v2.week.today') : str($day['weekday'])->ucfirst() }}</span>
                    <span class="dv2-day__egg">{{ $day['total'] ?? '+' }}</span>
                </button>
            @endforeach
        </div>
    </div>
</section>
