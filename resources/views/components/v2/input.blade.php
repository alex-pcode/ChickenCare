@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'hint' => null,
    'type' => 'text',
    'value' => '',
    'required' => false,
])

@php
    $id = $id ?? $name;
    $invalid = $name && isset($errors) && $errors->has($name);
    $describedBy = implode(' ', array_filter([$hint ? $id.'-hint' : null, $invalid ? $id.'-error' : null]));
@endphp

<x-v2.field :name="$name" :for="$id" :label="$label" :hint="$hint" :required="$required">
    <input type="{{ $type }}"
        @if ($id) id="{{ $id }}" @endif
        @if ($name) name="{{ $name }}" @endif
        value="{{ $name ? old($name, $value) : $value }}"
        @if ($required) required @endif
        @if ($invalid) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class('v2-input') }}>
</x-v2.field>
