@props([
    'title' => null,
    'subtitle' => null,
    'as' => 'section',
    'headingId' => null,
    'actions' => null,
])

<{{ $as }} {{ $attributes->class('v2-card')->merge($headingId ? ['aria-labelledby' => $headingId] : []) }}>
    @if ($title || $actions)
        <header class="v2-card__head">
            @if ($title)
                <div class="v2-card__heading">
                    <h2 class="v2-title" @if ($headingId) id="{{ $headingId }}" @endif>{{ $title }}</h2>
                    @if ($subtitle)
                        <p class="v2-muted">{{ $subtitle }}</p>
                    @endif
                </div>
            @endif
            @if ($actions)
                <div {{ $actions->attributes->class('v2-card__actions') }}>{{ $actions }}</div>
            @endif
        </header>
    @endif
    {{ $slot }}
</{{ $as }}>
