<tr id="feed-{{ $feed->id }}" @class(['xf2-depleted' => ! $feed->isActive()])>
    <x-v2.table.td kind="main">{{ $feed->brand }}</x-v2.table.td>
    <x-v2.table.td>{{ $feed->feed_type->label() }}</x-v2.table.td>
    <x-v2.table.td class="xf2-nowrap">{{ $feed->quantity }} {{ $feed->unit }}</x-v2.table.td>
    <x-v2.table.td kind="num">@usd($feed->total_cost)</x-v2.table.td>
    <x-v2.table.td class="xf2-nowrap">@include('feed.partials.status')</x-v2.table.td>
    <x-v2.table.td kind="actions">
        @if ($feed->isActive())
            <x-v2.button variant="quiet" size="small"
                hx-patch="{{ route('app.feed.deplete', $feed) }}"
                hx-indicator="#feed-spinner"
                hx-target="#feed-{{ $feed->id }}"
                hx-swap="outerHTML"
                :aria-label="__('feed.actions.mark_depleted_aria')">{{ __('feed.actions.mark_depleted') }}</x-v2.button>
        @endif
        <x-v2.link data-focus
            hx-get="{{ route('app.feed.edit-form', $feed) }}"
            hx-indicator="#feed-spinner"
            hx-target="#feed-{{ $feed->id }}"
            hx-swap="outerHTML"
            :aria-label="__('feed.actions.edit_aria')">{{ __('feed.actions.edit') }}</x-v2.link>
        <x-v2.button variant="ghost" size="small" :icon="true"
            hx-get="{{ route('app.feed.delete-confirm', $feed) }}"
            hx-indicator="#feed-spinner"
            hx-target="#modal-container"
            :aria-label="__('feed.actions.delete_aria')">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
            </svg>
        </x-v2.button>
    </x-v2.table.td>
</tr>
