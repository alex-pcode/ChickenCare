@php($type = $event->type->value ?? $event->type)

<div class="v2-card bv2-row" id="event-{{ $event->id }}">
    <p class="v2-timeline__meta">
        <span>{{ $event->date->translatedFormat('d. M Y.') }}</span>
        <x-v2.badge>{{ __('ui_v2.batches.event_types.'.$type) }}</x-v2.badge>
    </p>
    <p>{{ $event->description }}</p>
    @if ($event->affected_count)
        <p>{{ trans_choice('ui_v2.batches.birds_affected', $event->affected_count, ['count' => $event->affected_count]) }}</p>
    @endif
    @if ($event->notes)
        <p class="v2-muted">{{ \Illuminate\Support\Str::limit($event->notes, 100) }}</p>
    @endif
    <div class="bv2-actions">
        <x-v2.button variant="quiet" size="small" aria-label="{{ __('ui_v2.batches.edit') }}: {{ $event->description }}"
            hx-get="{{ route('app.batches.events.edit', [$batch, $event]) }}" hx-target="#event-form-area" hx-swap="innerHTML">{{ __('ui_v2.batches.edit') }}</x-v2.button>
        <x-v2.button variant="quiet" size="small" aria-label="{{ __('ui_v2.batches.delete') }}: {{ $event->description }}"
            hx-delete="{{ route('app.batches.events.destroy', [$batch, $event]) }}" hx-target="#event-{{ $event->id }}" hx-swap="outerHTML swap:500ms"
            hx-confirm="{{ __('ui_v2.batches.delete_event_confirm') }}">{{ __('ui_v2.batches.delete') }}</x-v2.button>
    </div>
</div>
