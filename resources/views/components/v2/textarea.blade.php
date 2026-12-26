@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'hint' => null,
    'value' => '',
    'required' => false,
    'rows' => 4,
])

@php
    $id = $id ?? $name;
    $invalid = $name && isset($errors) && $errors->has($name);
    $describedBy = implode(' ', array_filter([$hint ? $id.'-hint' : null, $invalid ? $id.'-error' : null]));
@endphp

<x-v2.field :name="$name" :for="$id" :label="$label" :hint="$hint" :required="$required">
    <textarea rows="{{ $rows }}"
        @if ($id) id="{{ $id }}" @endif
        @if ($name) name="{{ $name }}" @endif
        @if ($required) required @endif
        @if ($invalid) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class('v2-input v2-input--area') }}>{{ $name ? old($name, $value) : $value }}</textarea>
</x-v2.field>
