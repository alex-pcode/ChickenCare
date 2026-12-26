{{-- With `href` it is a link to another page, not a tab. --}}
@props([
    'active' => false,
    'href' => null,
])

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class('v2-tab') }}>{{ $slot }}</a>
@else
    <button type="button" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" {{ $attributes->class('v2-tab') }}>{{ $slot }}</button>
@endif
