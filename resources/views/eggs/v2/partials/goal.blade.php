{{-- Fills as eggs are counted, then again when they are saved. --}}
<div class="ev2-progress">
    <p class="ev2-progress__line">
        <strong>{{ __('dashboard_v2.compare.goal', ['year' => $goal['year']]) }}</strong>
        <span x-text="goalProgress">{{ __('dashboard_v2.compare.goal_progress', ['eggs' => $number($goal['eggs']), 'goal' => $number($goal['target'])]) }}</span>
    </p>
    <span class="ev2-progress__track" aria-hidden="true">
        <span class="ev2-progress__saved" style="width: {{ $goal['percent'] }}%" :style="{ width: goalWidth(goalSaved) }"></span>
        <span class="ev2-progress__new" x-show="goalAdded > 0" x-cloak :style="{ width: goalWidth(goalAdded) }"></span>
    </span>
    <p class="ev2-progress__line">
        <strong role="status" x-text="milestone"></strong>
        <span x-show="!milestone" x-text="goalNote">{{ $goal['remaining'] > 0
            ? trans_choice('dashboard_v2.compare.goal_left', $goal['remaining'], ['count' => $number($goal['remaining'])])
            : __('dashboard_v2.compare.goal_reached') }}</span>
        <span class="ev2-progress__gain" x-show="goalGain > 0" x-cloak :class="{ 'is-saved': gained > 0 && !changed }" x-text="`+${goalGain}`"></span>
    </p>
</div>
