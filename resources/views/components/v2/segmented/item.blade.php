@props([
    'active' => false,
    'href' => '#',
])

<a href="{{ $href }}" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" {{ $attributes->class('v2-segmented__item') }}>{{ $slot }}</a>
