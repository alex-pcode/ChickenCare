{{-- Clicking a tab marks it selected, so htmx-swapped tabs need no script of their own. --}}
@props(['label'])

<div {{ $attributes->class('v2-tabs') }} role="tablist" aria-label="{{ $label }}"
    x-data
    @click="const tab = $event.target.closest('[role=tab]'); if (tab) { $el.querySelectorAll('[role=tab]').forEach((item) => item.setAttribute('aria-selected', item === tab)) }">
    {{ $slot }}
</div>
