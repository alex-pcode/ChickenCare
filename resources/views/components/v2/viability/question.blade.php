{{-- One question of the calculator, shown on its own. `step` is its name in viability-v2.js;
    `title` replaces its usual wording; `hint` says how to decide; `fact` works that out for
    the visitor's own flock. --}}
@props([
    'step',
    'title' => null,
    'hint' => null,
    'fact' => null,
])

<div {{ $attributes->class('vv2-step') }} role="group" aria-labelledby="vv2-ask-{{ $step }}" @if ($hint) aria-describedby="vv2-hint-{{ $step }}" @endif
    x-show="step === '{{ $step }}'" @if ($step !== 'birds') x-cloak @endif>
    <h2 class="vv2-stage__title" id="vv2-ask-{{ $step }}" tabindex="-1">{{ $title ?? __("ui_v2.viability.question.{$step}") }}</h2>
    @if ($hint)
        <p class="vv2-step__hint" id="vv2-hint-{{ $step }}">{{ $hint }}</p>
    @endif

    <div class="vv2-step__control">{{ $slot }}</div>

    @if ($fact)
        <p class="vv2-step__fact" aria-live="polite" x-text="{{ $fact }}"></p>
    @endif
</div>
