@extends('layouts.app')

@section('title', __('batches.page.create_title'))

@section('content')
@php
    $mixes = collect(['hens', 'roosters', 'chicks', 'mixed'])->mapWithKeys(fn (string $mix) => [$mix => __('ui_v2.batches.mix.'.$mix)])->all();
    $ages = collect(\App\Enums\BatchAgeAtAcquisition::cases())->mapWithKeys(fn ($age) => [$age->value => $age->label()])->all();
@endphp

{{-- A rejected save would be swapped into the form by the app: it becomes an error instead.
    On window, so that it runs after the app's own handler. --}}
<div class="bf2" id="add-batch-form-container"
    x-on:htmx:before-swap.window="if ($event.detail.xhr.status === 422 && $root.contains($event.detail.requestConfig.elt)) { $event.detail.shouldSwap = false; $event.detail.isError = true }"
    x-data="{
        errors: [],
        mixes: @js($mixes),
        hens: {{ (int) old('hens_count', 0) }},
        brooding: {{ (int) old('brooding_count', 0) }},
        roosters: {{ (int) old('roosters_count', 0) }},
        chicks: {{ (int) old('chicks_count', 0) }},
        acquisitionDate: '{{ old('acquisition_date', now()->format('Y-m-d')) }}',
        get females() { return (Number(this.hens) || 0) + (Number(this.brooding) || 0); },
        get total() { return this.females + (Number(this.roosters) || 0) + (Number(this.chicks) || 0); },
        get mix() {
            if (this.females > 0 && ! this.roosters && ! this.chicks) return this.mixes.hens;
            if (this.roosters > 0 && ! this.females && ! this.chicks) return this.mixes.roosters;
            if (this.chicks > 0 && ! this.females && ! this.roosters) return this.mixes.chicks;
            return this.mixes.mixed;
        },
    }">
    <x-v2.button variant="quiet" size="small" :href="route('app.batches.index')" class="bf2-back"><span aria-hidden="true">←</span> {{ __('batches.actions.back_to_batches') }}</x-v2.button>

    <x-v2.banner type="error" x-show="errors.length > 0" x-cloak>
        <div>{{ __('ui_v2.batches.errors_heading') }}</div>
        <div x-text="errors.join(', ')"></div>
    </x-v2.banner>

    <x-v2.form-card
        :title="__('batches.page.create_title')"
        method="POST"
        :action="route('app.batches.store')"
        hx-post="{{ route('app.batches.store') }}"
        :hx-headers="json_encode(['Accept' => 'application/json'])"
        x-on:htmx:before-request="errors = []"
        x-on:htmx:response-error="errors = window.ChickenCare.htmx.extractErrors($event.detail.xhr); $nextTick(() => $root.scrollIntoView())">
        <x-v2.form-row>
            <x-v2.input name="batch_name" :label="__('ui_v2.batches.name')" :placeholder="__('ui_v2.batches.name_placeholder')" required />
            <x-v2.input name="breed" :label="__('ui_v2.batches.breed')" :placeholder="__('ui_v2.batches.breed_placeholder')" required />
        </x-v2.form-row>

        <fieldset class="bf2-counts">
            <legend>{{ __('ui_v2.batches.bird_counts') }} <span class="v2-muted">{{ __('ui_v2.batches.bird_counts_hint') }}</span></legend>
            <div class="bf2-counts__grid">
                @foreach (['hens', 'brooding', 'roosters', 'chicks'] as $kind)
                    <x-v2.input :name="$kind.'_count'" type="number" min="0" :label="__('ui_v2.batches.'.$kind)" x-model.number="{{ $kind }}" />
                @endforeach
            </div>
            <p class="bf2-composition" role="status" aria-live="polite">
                <span x-show="total === 0">{{ __('ui_v2.batches.composition_empty') }}</span>
                <span x-show="total > 0" x-cloak><strong x-text="@js(__('ui_v2.batches.composition_total')).replace(':count', total)"></strong> — <span x-text="mix"></span></span>
            </p>
        </fieldset>

        <x-v2.form-row :cols="4">
            <x-v2.select name="age_at_acquisition" :label="__('ui_v2.batches.age_at_acquisition')" :options="$ages" placeholder=""
                :value="\App\Enums\BatchAgeAtAcquisition::Adult->value" required />
            <x-v2.date name="acquisition_date" :label="__('ui_v2.batches.acquisition_date')" :value="now()->format('Y-m-d')"
                :max="now()->format('Y-m-d')" x-model="acquisitionDate" required />
            <x-v2.date name="actual_laying_start_date" :label="__('ui_v2.batches.laying_start_date')" x-bind:min="acquisitionDate" />
        </x-v2.form-row>

        <x-v2.form-row>
            <x-v2.input name="source" :label="__('ui_v2.batches.source')" :placeholder="__('ui_v2.batches.source_placeholder')" required />
            <x-v2.input name="cost" type="number" min="0" step="0.01" :value="0" :label="__('ui_v2.batches.cost')" />
        </x-v2.form-row>

        <x-v2.textarea name="notes" :label="__('ui_v2.batches.notes')" :placeholder="__('ui_v2.batches.notes_placeholder')" />

        <x-v2.submit class="bf2-submit" :label="__('batches.actions.add_batch')" :saving-label="__('ui.submit_button.saving')" />
    </x-v2.form-card>
</div>
@endsection
