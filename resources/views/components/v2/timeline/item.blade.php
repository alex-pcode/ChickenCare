@props([
    'date',
    'title',
    'type' => null,
    'kind' => null,
    'actions' => null,
])

<li {{ $attributes->class(['v2-timeline__item', 'v2-timeline__item--'.$kind => $kind]) }}>
    <p class="v2-timeline__meta">
        <span>{{ $date }}</span>
        @if ($type)
            <x-v2.badge>{{ $type }}</x-v2.badge>
        @endif
    </p>
    <h3 class="v2-timeline__title">{{ $title }}</h3>
    {{ $slot }}
    @if ($actions)
        <div {{ $actions->attributes->class('v2-timeline__actions') }}>{{ $actions }}</div>
    @endif
</li>
