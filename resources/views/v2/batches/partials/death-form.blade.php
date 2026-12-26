@php
    $t = fn (string $key, array $replace = []) => __('ui_v2.batches.'.$key, $replace);
    $isEdit = isset($death) && $death;
    $action = $isEdit
        ? route('app.batches.deaths.update', [$batch, $death])
        : route('app.batches.deaths.store', $batch);
    $causes = collect(\App\Enums\DeathCause::cases())->mapWithKeys(fn ($case) => [$case->value => $t('causes.'.$case->value)])->all();
    $htmx = new \Illuminate\View\ComponentAttributeBag($isEdit ? ['hx-put' => $action] : ['hx-post' => $action, 'data-offline-queue' => 'batch-deaths']);
@endphp

<x-v2.form-card :title="$isEdit ? $t('edit_death') : $t('record_death')" :subtitle="$t('current_birds', ['count' => $batch->current_count])"
    :action="$action" :method="$isEdit ? 'PUT' : 'POST'" :attributes="$htmx" hx-target="#tab-content" hx-swap="innerHTML">
    <x-v2.form-row>
        <x-v2.date name="date" :label="$t('date')" :value="$isEdit ? $death->date->format('Y-m-d') : ''" required />
        <x-v2.input name="count" type="number" :label="$t('count')" :value="$isEdit ? $death->count : ''" required />
    </x-v2.form-row>
    <x-v2.select name="cause" :label="$t('cause')" :options="$causes" :value="$isEdit ? ($death->cause->value ?? $death->cause) : ''" required />
    <x-v2.input name="description" :label="$t('description')" :value="$isEdit ? $death->description : ''" :placeholder="$t('loss_description_placeholder')" required />
    <x-v2.textarea name="notes" rows="2" :label="$t('notes')" :value="$isEdit ? $death->notes : ''" :placeholder="$t('loss_notes_placeholder')" />
    <div class="bv2-actions">
        <x-v2.submit variant="violet" size="small" :label="$isEdit ? $t('update_record') : $t('record_death')" />
        <x-v2.button variant="quiet" size="small"
            hx-get="{{ route('app.batches.show', $batch) }}?tab=deaths" hx-target="#tab-content" hx-swap="innerHTML">{{ $t('cancel') }}</x-v2.button>
    </div>
</x-v2.form-card>
