@php
    $isEdit = $mode === 'edit' && $flockEvent;
    $url = $isEdit
        ? route('app.flock.events.update', [$profile, $flockEvent])
        : route('app.flock.events.store', [$profile]);
    $types = collect(['acquisition', 'laying_start', 'broody', 'hatching', 'recount', 'other'])
        ->mapWithKeys(fn (string $type) => [$type => __('flock.form.types.'.$type)])
        ->all();
    $htmx = new \Illuminate\View\ComponentAttributeBag([$isEdit ? 'hx-put' : 'hx-post' => $url]);
@endphp

<x-v2.form-card
    :title="$isEdit ? __('flock.form.submit.edit') : __('flock.sections.add_event')"
    :method="$isEdit ? 'PUT' : 'POST'"
    :action="$url"
    :attributes="$htmx"
    hx-target="#events-timeline"
    hx-swap="innerHTML"
    hx-on::finally:request="if(window.ChickenCare.htmx.responseOf(event).ok && !{{ $isEdit ? 'true' : 'false' }}) { this.reset(); }">
    <x-v2.form-row :cols="4">
        {{-- autofocus: Edit brings the form into view, and the keyboard with it --}}
        <x-v2.select name="type" :label="__('flock.form.fields.type')" :options="$types"
            :value="$isEdit ? $flockEvent->type : ''" :autofocus="$isEdit" :placeholder="__('ui_v2.flock.select')" required />
        <x-v2.date name="date" :label="__('flock.form.fields.date')"
            :value="($isEdit ? $flockEvent->date : now())->format('Y-m-d')" required />
        <x-v2.input name="affected_birds" type="number" min="0" :label="__('flock.form.fields.affected_birds')"
            :value="$isEdit ? $flockEvent->affected_birds : ''" :placeholder="__('flock.form.placeholders.affected_birds')" />
    </x-v2.form-row>

    <x-v2.input name="description" maxlength="500" :label="__('flock.form.fields.description')"
        :value="$isEdit ? $flockEvent->description : ''" :placeholder="__('flock.form.placeholders.description')" required />
    <x-v2.textarea name="notes" rows="2" :label="__('flock.form.fields.notes')"
        :value="$isEdit ? $flockEvent->notes : ''" :placeholder="__('flock.form.placeholders.notes')" />

    <div class="fv2-actions">
        <x-v2.submit
            :label="$isEdit ? __('flock.form.submit.edit') : __('flock.form.submit.create')"
            :saving-label="__('ui.submit_button.saving')"
            :saved-label="__('ui.submit_button.saved')" />
        @if ($isEdit)
            <x-v2.button variant="quiet" size="small"
                hx-get="{{ route('app.flock.events.create', [$profile]) }}"
                hx-target="#event-form-container"
                hx-swap="innerHTML">{{ __('flock.form.submit.cancel') }}</x-v2.button>
        @endif
    </div>
</x-v2.form-card>
