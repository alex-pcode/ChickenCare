{{-- type: success | error. Alpine attributes (x-show, x-cloak) pass through. --}}
@props(['type' => 'success'])

<div {{ $attributes->class(['v2-banner', 'v2-banner--'.$type])->merge($type === 'error'
    ? ['role' => 'alert', 'aria-live' => 'assertive']
    : ['role' => 'status', 'aria-live' => 'polite']) }}>
    {{ $slot }}
</div>
