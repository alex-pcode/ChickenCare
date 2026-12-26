@php
    $justSaved = $justSaved ?? false;
    $revealDay = $revealDay ?? false;
    $number = fn (float|int $value): string => \Illuminate\Support\Number::format($value, maxPrecision: 1, locale: app()->getLocale());

    // Moves around the calendar without leaving the page. Still a normal link without JavaScript.
    $goTo = function (array $query): \Illuminate\View\ComponentAttributeBag {
        $url = route('app.eggs.v2', $query);

        return new \Illuminate\View\ComponentAttributeBag([
            'href' => $url,
            'hx-get' => $url,
            'hx-target' => '#eggs-v2',
            'hx-swap' => 'outerHTML',
            'hx-push-url' => 'true',
            'hx-boost' => 'false',
            'hx-disabled-elt' => 'unset', // the day arrows sit inside the save form
        ]);
    };

    // Picks a day and keeps the calendar on what it shows. A month follows the day when it leaves the month.
    $showDay = fn (\Carbon\CarbonInterface $date): \Illuminate\View\ComponentAttributeBag => $goTo([
        'view' => $calendar['month'] ? $date->format('Y-m') : $calendar['view'],
        'day' => $date->toDateString(),
    ]);
@endphp

<div class="dv2 ev2" id="eggs-v2">
    <div class="ev2-main">
        @include('eggs.v2.partials.day')
        @include('eggs.v2.partials.calendar')
    </div>

    {{-- Always here: the calendar is as tall for a week as for a month, so nothing moves with the dropdown --}}
    @if ($hasEntries)
        <div class="ev2-now">
            @include('eggs.v2.partials.months')
            @include('eggs.v2.partials.figures')
        </div>
        <div @class(['dv2-row' => $mix, 'ev2-row' => ! $mix])>
            @include('eggs.v2.partials.year')
            @includeWhen($mix, 'eggs.v2.partials.mix')
        </div>
    @endif
</div>
