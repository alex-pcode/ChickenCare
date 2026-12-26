@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'hint' => null,
    'options' => [],
    'value' => '',
    'required' => false,
    'placeholder' => __('ui_v2.flock.select'),
])

@php
    $id = $id ?? $name;
    $invalid = $name && isset($errors) && $errors->has($name);
    $describedBy = implode(' ', array_filter([$hint ? $id.'-hint' : null, $invalid ? $id.'-error' : null]));
    $selected = $name ? old($name, $value) : $value;
@endphp

<x-v2.field :name="$name" :for="$id" :label="$label" :hint="$hint" :required="$required">
    <select
        @if ($id) id="{{ $id }}" @endif
        @if ($name) name="{{ $name }}" @endif
        @if ($required) required @endif
        @if ($invalid) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class('v2-input v2-input--select') }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected == $optionValue)>{{ $optionLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>
</x-v2.field>
