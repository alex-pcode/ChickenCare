<input type="hidden" name="view" value="{{ $calendar['view'] }}">

<div class="ev2-form__count">
    <label for="{{ $prefix }}-count">{{ __('eggs_v2.groups.count') }}</label>
    <input class="ev2-input" id="{{ $prefix }}-count" type="number" name="count" inputmode="numeric" min="0" max="1000" step="1" required value="{{ $count }}">
</div>

@include('eggs.v2.partials.detail-fields')
