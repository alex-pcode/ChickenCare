{{-- Pass `events` (date, description, type) as to <x-ui.timeline>, or write <x-v2.timeline.item>s. --}}
@props(['events' => []])

<ol {{ $attributes->class('v2-timeline') }}>
    @foreach ($events as $event)
        <x-v2.timeline.item :date="\Carbon\Carbon::parse($event['date'])->format('M d, Y')" :title="$event['description']" :kind="$event['type'] ?? null" />
    @endforeach
    {{ $slot }}
</ol>
