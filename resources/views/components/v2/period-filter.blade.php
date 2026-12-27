{{-- Which year or month of records to show. `months` is the list from RecordPeriod::months(). htmx attributes pass to the select. --}}
@props([
    'months' => [],
    'period' => null,
])

{{-- One month of records leaves nothing to choose --}}
@if ($period || count($months) > 1)
    <select name="period" aria-label="{{ __('ui_v2.period.label') }}" autocomplete="off" data-from-url
        {{ $attributes->class('v2-input v2-input--select v2-period') }}>
        <option value="">{{ __('ui_v2.period.all') }}</option>
        @foreach (collect($months)->groupBy('year') as $year => $inYear)
            <optgroup label="{{ $year }}">
                <option value="{{ $year }}" @selected($period?->key === (string) $year)>{{ __('ui_v2.period.whole_year', ['year' => $year]) }}</option>
                @foreach ($inYear as $month)
                    <option value="{{ $month->format('Y-m') }}" @selected($period?->key === $month->format('Y-m'))>{{ str($month->translatedFormat('F Y'))->ucfirst() }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
@endif
