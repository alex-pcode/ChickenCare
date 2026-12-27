<x-v2.form-card
    :title="__('feed.form.title')"
    :subtitle="__('feed.form.subtitle')"
    method="POST"
    action="{{ route('app.feed.store') }}"
    hx-post="{{ route('app.feed.store') }}"
    hx-target="#feed-entries-body"
    hx-swap="afterbegin"
    data-offline-queue="feed"
    :hx-headers="json_encode(['Accept' => 'application/json'])"
    x-on:htmx:before:request="submitting = true; errors = []; success = false"
    x-on:htmx:finally:request="submitting = false; if (window.ChickenCare.htmx.responseOf($event).ok) { success = true; window.ChickenCare.htmx.resetForm($event); setTimeout(() => success = false, 3000); }"
    x-on:htmx:response:error="errors = window.ChickenCare.htmx.extractErrors($event)">
    <x-v2.form-row :cols="2">
        <x-v2.input name="brand" :label="__('feed.form.fields.brand')" :placeholder="__('feed.form.placeholders.brand')" required />
        <x-v2.select name="feed_type" :label="__('feed.form.fields.feed_type')"
            :options="collect(\App\Enums\FeedType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()"
            :placeholder="__('feed.form.placeholders.feed_type')" required />
    </x-v2.form-row>

    <x-v2.form-row :cols="4">
        <x-v2.input name="quantity" :label="__('feed.form.fields.quantity')" type="number" :placeholder="__('feed.form.placeholders.quantity')" step="0.01" min="0.01" required />
        <x-v2.select name="unit" :label="__('feed.form.fields.unit')" :options="['kg' => 'kg', 'lbs' => 'lbs']" :placeholder="__('feed.form.placeholders.unit')" required />
        <x-v2.input name="total_cost" :label="__('feed.form.fields.total_cost')" type="number" :placeholder="__('feed.form.placeholders.total_cost')" step="0.01" min="0.01" required />
    </x-v2.form-row>

    <x-v2.form-row :cols="2">
        <x-v2.date name="opened_date" :label="__('feed.form.fields.opened_date')" :value="now()->format('Y-m-d')" :max="now()->format('Y-m-d')" />
        <x-v2.input name="batch_number" :label="__('feed.form.fields.batch_number')" :placeholder="__('feed.form.placeholders.batch_number')" />
    </x-v2.form-row>

    <x-v2.submit class="xf2-submit"
        :label="__('feed.form.submit')"
        :saving-label="__('ui.submit_button.saving')"
        :saved-label="__('ui.submit_button.saved')" />
</x-v2.form-card>
