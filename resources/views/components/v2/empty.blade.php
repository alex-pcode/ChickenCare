@props([
    'title',
    'description' => null,
    'image' => null,
    'action' => null,
    'actionLabel' => __('ui.empty_state.action_label'),
])

<div {{ $attributes->class('v2-empty') }} role="status">
    @if ($image)
        <img src="{{ asset($image) }}" alt="" loading="lazy">
    @endif
    <h3 class="v2-title">{{ $title }}</h3>
    @if ($description)
        <p>{{ $description }}</p>
    @endif
    @if ($action)
        {{-- Own hx-target/swap, or a surrounding list region hijacks the boosted link --}}
        <x-v2.button :href="$action" hx-target="body" hx-swap="innerHTML">{{ $actionLabel }}</x-v2.button>
    @endif
    {{ $slot }}
</div>
