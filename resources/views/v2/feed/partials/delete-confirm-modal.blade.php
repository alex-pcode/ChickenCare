<x-v2.confirm-delete
    :id="'delete-confirm-'.$feed->id"
    :url="route('app.feed.destroy', $feed)"
    :target="'#feed-'.$feed->id"
    :title="__('feed.delete_modal.title')"
    :message="__('feed.delete_modal.message', ['brand' => $feed->brand, 'type' => $feed->feed_type->label(), 'quantity' => $feed->quantity, 'unit' => $feed->unit, 'amount' => \App\Support\Money::usd($feed->total_cost)])"
    :confirm-text="__('feed.delete_modal.confirm')" />
