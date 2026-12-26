{{-- Two numbers, an arrow and a change pill. upIsGood decides the pill's colour. --}}
@props([
    'title' => null,
    'before' => null,
    'after' => null,
    'format' => 'number',
    'precision' => null,
    'upIsGood' => true,
    'empty' => null,
    'bare' => false,
    'actions' => null,
])

@php
    $format_ = function (float|int|string|null $value) use ($format, $precision): string {
        return match ($format) {
            'currency' => '$'.number_format((float) $value, $precision ?? 2),
            'percentage' => number_format((float) $value, $precision ?? 1).'%',
            'decimal' => number_format((float) $value, $precision ?? 2),
            default => number_format((float) $value, $precision ?? 0),
        };
    };

    $from = (float) ($before['value'] ?? 0);
    $to = (float) ($after['value'] ?? 0);
    $direction = $to <=> $from;
    // Nothing to take a percentage of when the earlier figure is zero
    $percent = $from != 0 ? round(abs(($to - $from) / $from) * 100, 1) : null;
    $good = $direction === ($upIsGood ? 1 : -1);
@endphp

<{{ $bare ? 'div' : 'section' }} {{ $attributes->class(['v2-comparison', 'v2-card' => ! $bare]) }}>
    <header class="v2-comparison__head">
        @if ($title)
            <h3 class="v2-comparison__title">{{ $title }}</h3>
        @endif
        @if ($actions)
            <div {{ $actions->attributes->class('v2-comparison__actions') }}>{{ $actions }}</div>
        @endif
        @if ($empty === null && $direction !== 0 && $percent !== null)
            <span @class(['v2-change', 'v2-change--up' => $good, 'v2-change--down' => ! $good])>
                <span aria-hidden="true">{{ $direction > 0 ? '↗' : '↘' }}</span>
                {{ $direction > 0 ? '+' : '−' }}{{ $percent }}%
                <span class="v2-sr">{{ $good ? __('ui_v2.comparison.better') : __('ui_v2.comparison.worse') }}</span>
            </span>
        @endif
    </header>

    @if ($empty !== null)
        <p class="v2-muted">{{ $empty }}</p>
    @else
        <dl class="v2-comparison__grid">
            <div>
                <dt>{{ $before['label'] }}</dt>
                <dd>{{ $format_($before['value']) }}</dd>
            </div>
            <span class="v2-comparison__arrow" aria-hidden="true">→</span>
            <div>
                <dt>{{ $after['label'] }}</dt>
                <dd>{{ $format_($after['value']) }}</dd>
            </div>
        </dl>
    @endif
    {{ $slot }}
</{{ $bare ? 'div' : 'section' }}>
