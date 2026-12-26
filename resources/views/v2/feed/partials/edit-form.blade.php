{{-- data-refresh-keep: a refresh of the list must not wipe what is being typed here --}}
<tr id="feed-{{ $feed->id }}" class="v2-row--editing" data-refresh-keep>
    <x-v2.table.td kind="main">
        <input type="text" name="brand" value="{{ $feed->brand }}" class="v2-input" maxlength="255" aria-label="{{ __('feed.form.fields.brand') }}" required>
    </x-v2.table.td>
    <x-v2.table.td>
        <select name="feed_type" class="v2-input v2-input--select" aria-label="{{ __('feed.form.fields.feed_type') }}" required>
            @foreach (\App\Enums\FeedType::cases() as $type)
                <option value="{{ $type->value }}" @selected($feed->feed_type === $type)>{{ $type->label() }}</option>
            @endforeach
        </select>
    </x-v2.table.td>
    <x-v2.table.td>
        <div class="xf2-amount">
            <input type="number" name="quantity" value="{{ $feed->quantity }}" class="v2-input" step="0.01" min="0.01" aria-label="{{ __('feed.form.fields.quantity') }}" required>
            <select name="unit" class="v2-input v2-input--select" aria-label="{{ __('feed.form.fields.unit') }}" required>
                <option value="kg" @selected($feed->unit === 'kg')>kg</option>
                <option value="lbs" @selected($feed->unit === 'lbs')>lbs</option>
            </select>
        </div>
    </x-v2.table.td>
    <x-v2.table.td kind="num">
        <input type="number" name="total_cost" value="{{ $feed->total_cost }}" class="v2-input" step="0.01" min="0.01" aria-label="{{ __('feed.form.fields.total_cost') }}" required>
    </x-v2.table.td>
    <x-v2.table.td>@include('feed.partials.status')</x-v2.table.td>
    <x-v2.table.td kind="actions">
        <x-v2.button variant="violet" size="small"
            hx-put="{{ route('app.feed.update', $feed) }}"
            hx-indicator="#feed-spinner"
            hx-include="closest tr"
            hx-target="closest tr"
            hx-swap="outerHTML"
            :aria-label="__('feed.actions.save_aria')">{{ __('feed.actions.save') }}</x-v2.button>
        <x-v2.button variant="quiet" size="small"
            hx-get="{{ route('app.feed.show-row', $feed) }}"
            hx-indicator="#feed-spinner"
            hx-target="closest tr"
            hx-swap="outerHTML"
            :aria-label="__('feed.actions.cancel_aria')">{{ __('feed.actions.cancel') }}</x-v2.button>
    </x-v2.table.td>
</tr>
