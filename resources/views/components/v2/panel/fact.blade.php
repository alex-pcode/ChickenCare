@props([
    'label',
    'value' => null,
    'href' => null,
])

<li>
    <{{ $href ? 'a' : 'div' }} {{ $attributes->class('v2-panel__fact')->merge($href ? ['href' => $href] : []) }}>
        <span class="v2-panel__label">{{ $label }}</span>
        <span class="v2-panel__value">{{ trim($slot) !== '' ? $slot : $value }}</span>
    </{{ $href ? 'a' : 'div' }}>
</li>
