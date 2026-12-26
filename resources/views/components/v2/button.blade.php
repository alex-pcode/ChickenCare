@props([
    'variant' => 'yolk',
    'size' => null,
    'href' => null,
    'type' => 'button',
    'icon' => false,
])

@php
    $classes = ['v2-btn', 'v2-btn--'.$variant, 'v2-btn--small' => $size === 'small', 'v2-btn--icon' => $icon];
@endphp

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
