{{-- Related figures sharing one card. --}}
@props([
    'title' => null,
    'headingId' => null,
    'actions' => null,
])

<x-v2.card :title="$title" :heading-id="$headingId" :actions="$actions" :attributes="$attributes">
    <dl class="v2-figures">{{ $slot }}</dl>
</x-v2.card>
