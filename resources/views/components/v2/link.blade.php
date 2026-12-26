{{-- Underlined link; a <button> when there is nowhere to go. --}}
@props([
    'href' => null,
    'type' => 'button',
])

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class('v2-link') }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class('v2-link') }}>{{ $slot }}</button>
@endif
