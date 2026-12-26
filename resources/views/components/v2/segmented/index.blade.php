{{-- A small switch between a few views of the same thing. Put <x-v2.segmented.item>s inside. --}}
@props(['label' => null])

<div role="tablist" @if ($label) aria-label="{{ $label }}" @endif {{ $attributes->class('v2-segmented') }}>
    {{ $slot }}
</div>
