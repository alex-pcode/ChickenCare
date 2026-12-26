@php
    $type = $event->type instanceof \App\Enums\BatchEventType ? $event->type : \App\Enums\BatchEventType::tryFrom((string) $event->type);
@endphp

<x-v2.timeline.item :date="$event->date->translatedFormat('d. M Y.')" :title="$event->description"
    :type="$type ? $type->icon().' '.__('ui_v2.batches.event_types.'.$type->value) : \Illuminate\Support\Str::headline($event->type)">
    @if ($event->affected_count)
        <p>{{ trans_choice('ui_v2.batches.birds_affected', $event->affected_count, ['count' => $event->affected_count]) }}</p>
    @endif
    @if ($event->notes)
        <p class="v2-muted">{{ $event->notes }}</p>
    @endif
</x-v2.timeline.item>
