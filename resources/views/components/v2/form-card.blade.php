{{-- A card holding a form. Attributes (hx-*, data-*) go on the <form>. --}}
@props([
    'action',
    'method' => 'POST',
    'title' => null,
    'subtitle' => null,
])

@php
    $verb = strtoupper($method);
    $native = in_array($verb, ['GET', 'POST'], true);
@endphp

<x-v2.card :title="$title" :subtitle="$subtitle">
    <form action="{{ $action }}" method="{{ $native ? $verb : 'POST' }}" {{ $attributes->class('v2-form') }}>
        @if ($verb !== 'GET')
            @csrf
        @endif
        @unless ($native)
            @method($verb)
        @endunless
        {{ $slot }}
    </form>
</x-v2.card>
