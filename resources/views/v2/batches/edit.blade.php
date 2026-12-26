@extends('layouts.app')

@section('title', __('ui_v2.batches.edit_title'))

@section('content')
@php
    $types = collect(['hens', 'roosters', 'chicks', 'mixed'])->mapWithKeys(fn (string $type) => [$type => __('ui_v2.batches.type_names.'.$type)])->all();
    $ages = collect(\App\Enums\BatchAgeAtAcquisition::cases())->mapWithKeys(fn ($age) => [$age->value => $age->label()])->all();
@endphp

<div class="bf2">
    <x-v2.button variant="quiet" size="small" :href="route('app.batches.show', $batch)" class="bf2-back"><span aria-hidden="true">←</span> {{ __('ui_v2.batches.back_to_batch') }}</x-v2.button>

    {{-- hx-boost off: a boosted save that fails validation replaces the whole page with a bare list of errors --}}
    <x-v2.form-card :title="__('ui_v2.batches.edit_title')" method="PUT" :action="route('app.batches.update', $batch)" hx-boost="false">
        <x-v2.form-row>
            <x-v2.input name="batch_name" :label="__('ui_v2.batches.name')" :value="$batch->batch_name" required />
            <x-v2.input name="breed" :label="__('ui_v2.batches.breed')" :value="$batch->breed" required />
        </x-v2.form-row>

        <x-v2.form-row>
            <x-v2.select name="type" :label="__('ui_v2.batches.type')" :options="$types" :value="$batch->type" required />
            <x-v2.select name="age_at_acquisition" :label="__('ui_v2.batches.age_at_acquisition')" :options="$ages" :value="$batch->age_at_acquisition?->value" required />
        </x-v2.form-row>

        <x-v2.form-row>
            <x-v2.input name="initial_count" type="number" :label="__('ui_v2.batches.initial_count')" :value="$batch->initial_count" readonly />
            <x-v2.input name="current_count" type="number" min="0" :label="__('ui_v2.batches.current_count')" :value="$batch->current_count" required />
        </x-v2.form-row>

        <x-v2.form-row :cols="4">
            @foreach (['hens', 'roosters', 'chicks', 'brooding'] as $kind)
                <x-v2.input :name="$kind.'_count'" type="number" min="0" :label="__('ui_v2.batches.'.$kind)" :value="$batch->{$kind.'_count'}" required />
            @endforeach
        </x-v2.form-row>

        <x-v2.form-row :cols="4">
            <x-v2.date name="acquisition_date" :label="__('ui_v2.batches.acquisition_date')" :value="$batch->acquisition_date->format('Y-m-d')" required />
            <x-v2.date name="expected_laying_start_date" :label="__('ui_v2.batches.expected_laying_start')" :value="$batch->expected_laying_start_date?->format('Y-m-d')" />
            <x-v2.date name="actual_laying_start_date" :label="__('ui_v2.batches.actual_laying_start')" :value="$batch->actual_laying_start_date?->format('Y-m-d')" />
        </x-v2.form-row>

        <x-v2.form-row>
            <x-v2.input name="source" :label="__('ui_v2.batches.source')" :value="$batch->source" required />
            <x-v2.input name="cost" type="number" min="0" step="0.01" :label="__('ui_v2.batches.cost')" :value="$batch->cost" required />
        </x-v2.form-row>

        <x-v2.textarea name="notes" :label="__('ui_v2.batches.notes')" :value="$batch->notes" />

        <x-v2.submit class="bf2-submit" :label="__('ui_v2.batches.update_batch')" :saving-label="__('ui.submit_button.saving')" />
    </x-v2.form-card>
</div>
@endsection
