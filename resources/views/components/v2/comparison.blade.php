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
@endphp

<{{ $bare ? 'div' : 'section' }} {{ $attributes->class(['v2-comparison', 'v2-card' => ! $bare]) }}>
    <header class="v2-comparison__head">
        @if ($title)
            <h3 class="v2-comparison__title">{{ $title }}</h3>
        @endif
        @if ($actions)
            <div {{ $actions->attributes->class('v2-comparison__actions') }}>{{ $actions }}</div>
        @endif
        @if ($empty === null)
            <x-v2.change :before="$before['value'] ?? 0" :after="$after['value'] ?? 0" :up-is-good="$upIsGood" />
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
