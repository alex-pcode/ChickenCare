@if ($feed->isActive())
    <x-v2.badge tone="up">{{ __('feed.status.active') }}</x-v2.badge>
@else
    {{ trans_choice('feed.status.days', $feed->durationInDays(), ['count' => $feed->durationInDays()]) }}
@endif
