{{-- tone: neutral | up | down | warn --}}
@props(['tone' => 'neutral'])

<span {{ $attributes->class(['v2-badge', 'v2-badge--'.$tone]) }}>{{ $slot }}</span>
