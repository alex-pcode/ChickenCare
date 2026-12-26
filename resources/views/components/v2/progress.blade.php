@props([
    'label',
    'value',
    'max',
    'showValues' => false,
])

@php
    $percent = $max > 0 ? max(0, min((int) round($value / $max * 100), 100)) : 0;
@endphp

<div {{ $attributes->class('v2-progress') }}>
    <p class="v2-progress__head">
        <span>{{ $label }}</span>
        <strong>{{ $percent }}%</strong>
    </p>
    <div class="v2-meter" role="progressbar" aria-label="{{ $label }}" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="{{ $max }}">
        <span style="width: {{ $percent }}%"></span>
    </div>
    @if ($showValues)
        <p class="v2-muted">{{ $value }} / {{ $max }}</p>
    @endif
    {{ $slot }}
</div>
