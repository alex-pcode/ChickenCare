@php
    $t = fn (string $key, array $replace = []) => __('ui_v2.batches.'.$key, $replace);
    $isEdit = isset($event) && $event;
    $action = $isEdit
        ? route('app.batches.events.update', [$batch, $event])
        : route('app.batches.events.store', $batch);
    $types = collect(\App\Enums\BatchEventType::cases())->mapWithKeys(fn ($case) => [$case->value => $t('event_types.'.$case->value)])->all();
    $htmx = new \Illuminate\View\ComponentAttributeBag([$isEdit ? 'hx-put' : 'hx-post' => $action]);
@endphp

<x-v2.form-card :title="$isEdit ? $t('edit_event') : $t('add_event')" :action="$action" :method="$isEdit ? 'PUT' : 'POST'" :attributes="$htmx"
    hx-target="#tab-content" hx-swap="innerHTML">
    <x-v2.form-row>
        <x-v2.date name="date" :label="$t('date')" :value="$isEdit ? $event->date->format('Y-m-d') : ''" required />
        <x-v2.select name="type" :label="$t('type')" :options="$types" :value="$isEdit ? $event->type->value : ''" required />
    </x-v2.form-row>
    <x-v2.input name="description" :label="$t('description')" :value="$isEdit ? $event->description : ''" :placeholder="$t('description_placeholder')" required />
    <x-v2.input name="affected_count" type="number" :label="$t('affected_count')" :value="$isEdit ? $event->affected_count : ''" :placeholder="$t('affected_placeholder')" />
    <x-v2.textarea name="notes" rows="2" :label="$t('notes')" :value="$isEdit ? $event->notes : ''" :placeholder="$t('details_placeholder')" />
    <div class="bv2-actions">
        <x-v2.submit variant="violet" size="small" :label="$isEdit ? $t('update_event') : $t('add_event')" />
        <x-v2.button variant="quiet" size="small"
            hx-get="{{ route('app.batches.show', $batch) }}?tab=events" hx-target="#tab-content" hx-swap="innerHTML">{{ $t('cancel') }}</x-v2.button>
    </div>
</x-v2.form-card>
