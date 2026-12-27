@php
    $date = $day['date'];
    $isLogged = $day['total'] !== null;
    $title = match (true) {
        $isLogged && $day['isToday'] => trans_choice('dashboard_v2.logger.logged_today', $day['total']),
        $isLogged => trans_choice('eggs_v2.day.logged', $day['total']),
        $day['isToday'] => __('dashboard_v2.logger.question'),
        default => __('eggs_v2.day.question'),
    };
    $hint = match (true) {
        $isLogged => __('dashboard_v2.logger.hint_logged'),
        $day['isFirst'] => __('dashboard_v2.logger.hint_first'),
        $day['usual'] !== null => __($day['isToday'] ? 'dashboard_v2.logger.hint_usual' : 'eggs_v2.day.hint_usual', ['count' => $day['usual']]),
        default => __('dashboard_v2.logger.hint_missing'),
    };
    $loggerConfig = [
        'days' => [['date' => $date->toDateString(), 'total' => $day['total'], 'detailed' => $day['detailed']]],
        'text' => [
            'save' => explode('|', __('dashboard_v2.logger.save')),
            'change' => explode('|', __('dashboard_v2.logger.change')),
            'saved' => __('dashboard_v2.logger.saved'),
            'goalProgress' => __('dashboard_v2.compare.goal_progress'),
            'goalLeft' => explode('|', __('dashboard_v2.compare.goal_left')),
            'milestones' => [
                25 => __('eggs_v2.goal.quarter'),
                50 => __('eggs_v2.goal.half'),
                75 => __('eggs_v2.goal.three_quarters'),
                100 => __('dashboard_v2.compare.goal_reached'),
            ],
        ],
        'goal' => $goal ? ['eggs' => $goal['eggs'], 'target' => $goal['target'], 'justSaved' => $justSaved] : null,
    ];
    $format = $date->isSameYear($today) ? 'dashboard_v2.dates.today' : 'eggs_v2.dates.day_year';
@endphp

<section class="ev2-day" aria-labelledby="ev2-day-title">
    <form class="dv2-logger__form"
          method="POST"
          action="{{ route('app.eggs.v2.day') }}"
          hx-post="{{ route('app.eggs.v2.day') }}"
          hx-target="#eggs-v2"
          hx-swap="outerHTML"
          hx-disable="find .dv2-btn"
          hx-status:422="target:#dv2-logger-errors swap:innerHTML"
          data-offline-queue="eggs"
          @submit="rememberGoal()"
          x-data="eggLogger(@js($loggerConfig))">
        @csrf
        <input type="hidden" name="date" value="{{ $date->toDateString() }}">
        <input type="hidden" name="view" value="{{ $calendar['view'] }}">

        <header class="dv2-logger__head">
            <div class="ev2-day__date">
                <p>{{ str($date->translatedFormat(__($format)))->ucfirst() }}</p>
                <a class="ev2-arrow" id="ev2-day-previous" aria-label="{{ __('eggs_v2.day.previous') }}" {{ $showDay($date->copy()->subDay()) }}>
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
                </a>
                @unless ($day['isToday'])
                    <a class="ev2-arrow" id="ev2-day-next" aria-label="{{ __('eggs_v2.day.next') }}" {{ $showDay($date->copy()->addDay()) }}>
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                    </a>
                @endunless
            </div>
            <img class="ev2-day__hen" :class="{ 'is-happy': gained > 0 }" src="{{ asset('images/hen-on-eggs.webp') }}" alt="" width="1024" height="1024">
            <h2 class="dv2-title dv2-logger__title" id="ev2-day-title" tabindex="-1"
                @if ($revealDay) x-init="revealEggDay($el)" @elseif ($justSaved) x-init="$el.focus({ preventScroll: true })" @endif>{{ $title }}</h2>
            <p class="dv2-logger__hint">{{ $hint }}</p>
        </header>

        <div class="dv2-logger__controls">
            @include('dashboard.v2.partials.quick-counts', ['usual' => $day['usual']])
            <div class="dv2-stepper">
                <button type="button" class="dv2-stepper__btn" @click="set(count - 1)" :disabled="count <= day.detailed"
                        aria-label="{{ __('dashboard_v2.logger.fewer') }}">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/></svg>
                </button>
                <input class="dv2-stepper__count" type="number" name="count" inputmode="numeric" min="0" max="1000" step="1" required
                       value="{{ $day['total'] ?? 0 }}" aria-label="{{ __('dashboard_v2.logger.count_label') }}"
                       :value="count" @focus="$event.target.select()" @input="type($event.target.value)" @blur="set(count); $event.target.value = count">
                <button type="button" class="dv2-stepper__btn" @click="set(count + 1)" :disabled="count >= 1000"
                        aria-label="{{ __('dashboard_v2.logger.more') }}">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg>
                </button>
            </div>
            @includeWhen($goal, 'eggs.v2.partials.goal')
            @unless ($isLogged)
                <div class="ev2-details" x-data="{ describing: false }" :class="{ 'is-describing': describing }">
                    <button type="button" class="ev2-textbtn ev2-groups__add" x-show="!describing"
                            @click="describing = true; $nextTick(() => $refs.details.querySelector('input').focus())">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.75" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg>
                        {{ __('eggs_v2.groups.add') }}
                    </button>
                    {{-- Disabled fields aren't sent, so closing this leaves them out of the save. --}}
                    <fieldset x-ref="details" x-show="describing" x-cloak disabled :disabled="!describing" aria-label="{{ __('eggs_v2.groups.heading') }}">
                        <div class="ev2-form">
                            <p class="dv2-muted">{{ __('eggs_v2.day.details_hint') }}</p>
                            @include('eggs.v2.partials.detail-fields', ['prefix' => 'ev2-day', 'group' => null])
                        </div>
                        <button type="button" class="ev2-textbtn" @click="describing = false">{{ __('eggs_v2.day.details_close') }}</button>
                    </fieldset>
                </div>
            @endunless
            <button type="submit" @class(['dv2-btn', 'is-quiet' => ! $day['total']]) :class="{ 'is-quiet': count === 0 }" :disabled="!changed" x-text="buttonText">{{ trans_choice('dashboard_v2.logger.save', $day['total'] ?? 0) }}</button>
            <div id="dv2-logger-errors" aria-live="assertive"></div>
        </div>
    </form>

    @if ($isLogged)
        @include('eggs.v2.partials.groups')
    @endif

    @includeWhen($hasEntries, 'eggs.v2.partials.figures')
</section>
