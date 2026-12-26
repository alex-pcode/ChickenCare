{{-- One figure in the panel's dark band. `change` (an <x-v2.change>) sits beside the number; `note` is a third line, level across the row. --}}
@props([
    'label',
    'value' => null,
    'href' => null,
    'note' => null,
    'change' => null,
])

<li>
    <{{ $href ? 'a' : 'div' }} {{ $attributes->class('v2-panel__fact')->merge($href ? ['href' => $href] : []) }}>
        <span class="v2-panel__label">{{ $label }}</span>
        <span class="v2-panel__value">{{ trim($slot) !== '' ? $slot : $value }}{{ $change }}</span>
        @if ($note !== null)
            <span class="v2-panel__note">{{ $note }}</span>
        @endif
    </{{ $href ? 'a' : 'div' }}>
</li>
