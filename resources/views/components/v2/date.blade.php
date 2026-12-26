@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'hint' => null,
    'value' => '',
    'required' => false,
])

<x-v2.input type="date" :name="$name" :id="$id" :label="$label" :hint="$hint" :value="$value" :required="$required" :attributes="$attributes" />
