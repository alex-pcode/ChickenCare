{{-- Violet hero: illustration, title, status, optional action, then key figures in the darker band.
    `lead` is a small control left of the title (a way back); it is laid out for panels without a picture. --}}
@props([
    'title' => null,
    'image' => null,
    'alt' => '',
    'motion' => 'entrance',
    'headingId' => 'v2-panel-title',
    'titleAs' => 'h2',
    'action' => null,
    'lead' => null,
    'facts' => null,
    'band' => null,
])

<section {{ $attributes->class(['v2-panel', 'v2-panel--plain' => ! $image, 'v2-panel--lead' => $lead])->merge($title ? ['aria-labelledby' => $headingId] : []) }}>
    <div class="v2-panel__top">
        @if ($lead)
            <div class="v2-panel__lead">{{ $lead }}</div>
        @endif
        @if ($title)
            <{{ $titleAs }} class="v2-panel__title" id="{{ $headingId }}">{{ $title }}</{{ $titleAs }}>
        @endif
        @if (trim($slot) !== '')
            <div class="v2-panel__status" role="status">{{ $slot }}</div>
        @endif
        @if ($action)
            <div {{ $action->attributes->class('v2-panel__action') }}>{{ $action }}</div>
        @endif
        @if ($image)
            <img src="{{ asset($image) }}" alt="{{ $alt }}" @class(['v2-panel__image', 'v2-motion-'.$motion => $motion !== 'none'])>
        @endif
    </div>

    @if ($facts)
        <ul {{ $facts->attributes->class('v2-panel__facts') }}>{{ $facts }}</ul>
    @endif

    @if ($band)
        <div {{ $band->attributes->class('v2-panel__band') }}>{{ $band }}</div>
    @endif
</section>
