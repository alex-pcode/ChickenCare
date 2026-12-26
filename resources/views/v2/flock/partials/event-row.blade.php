@php($type = in_array($event->type, ['acquisition', 'laying_start', 'broody', 'hatching', 'recount'], true) ? $event->type : 'other')

<x-v2.timeline.item id="event-{{ $event->id }}" :kind="$type"
    :date="$event->date->translatedFormat('d. M Y.')"
    :type="__('flock.timeline.types.'.$type)"
    :title="$event->description">
    @if ($event->affected_birds)
        <p>{{ trans_choice('flock.timeline.affected_birds', $event->affected_birds, ['count' => $event->affected_birds]) }}</p>
    @endif
    @if ($event->notes)
        <p class="v2-muted">{{ $event->notes }}</p>
    @endif
    <x-slot:actions>
        @include('flock.partials.event-actions', ['event' => $event, 'profile' => $profile])
    </x-slot:actions>
</x-v2.timeline.item>
