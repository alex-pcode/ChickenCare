{{-- Pill with the change from one figure to the next. upIsGood decides its colour. --}}
@props([
    'before' => 0,
    'after' => 0,
    'upIsGood' => true,
])

@php
    $from = (float) $before;
    $to = (float) $after;
    $direction = $to <=> $from;
    // Nothing to take a percentage of when the earlier figure is zero
    $percent = $from != 0 ? round(abs(($to - $from) / $from) * 100, 1) : null;
    $good = $direction === ($upIsGood ? 1 : -1);
@endphp

@if ($direction !== 0 && $percent !== null)
    <span {{ $attributes->class(['v2-change', 'v2-change--up' => $good, 'v2-change--down' => ! $good]) }}>
        <span aria-hidden="true">{{ $direction > 0 ? '↗' : '↘' }}</span>
        {{ $direction > 0 ? '+' : '−' }}{{ $percent }}%
        <span class="v2-sr">{{ $good ? __('ui_v2.comparison.better') : __('ui_v2.comparison.worse') }}</span>
    </span>
@endif
