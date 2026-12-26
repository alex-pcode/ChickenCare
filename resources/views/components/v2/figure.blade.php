{{-- One number and its label. Use inside <x-v2.figures>. --}}
@props([
    'label',
    'value' => null,
    'format' => null,
    'precision' => null,
    'unit' => null,
])

@php
    $formatted = match ($format) {
        'currency' => '$'.number_format((float) $value, $precision ?? 2),
        'percentage' => number_format((float) $value, $precision ?? 1).'%',
        'decimal' => number_format((float) $value, $precision ?? 2),
        'number' => number_format((float) $value, $precision ?? 0),
        default => $value,
    };
@endphp

<div {{ $attributes->class('v2-figure') }}>
    <dt class="v2-figure__label">{{ $label }}</dt>
    <dd class="v2-figure__value">
        @if (trim($slot) !== '')
            {{ $slot }}
        @else
            {{ $formatted }}
        @endif
        @if ($unit)<span class="v2-figure__unit">{{ $unit }}</span>@endif
    </dd>
</div>
