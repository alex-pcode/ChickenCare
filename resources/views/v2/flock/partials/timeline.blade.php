@if ($events->isEmpty())
    <x-v2.empty :title="__('flock.timeline.empty_title')" :description="__('flock.timeline.empty_description')" image="images/v2/hen-shrug-sm.webp" />
@else
    <x-v2.timeline>
        @foreach ($events as $event)
            @include('flock.partials.event-row', ['event' => $event, 'profile' => $profile])
        @endforeach
    </x-v2.timeline>
@endif
