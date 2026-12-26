{{-- Label, hint and error around one control. --}}
@props([
    'name' => null,
    'label' => null,
    'for' => null,
    'hint' => null,
    'required' => false,
])

@php
    $for = $for ?? $name;
    $error = $name && isset($errors) ? $errors->first($name) : '';
@endphp

<div {{ $attributes->class(['v2-field', 'v2-field--error' => $error !== '']) }}>
    @if ($label)
        <label class="v2-field__label" @if ($for) for="{{ $for }}" @endif>
            {{ $label }}
            @if ($required)<span class="v2-field__required" aria-hidden="true">*</span>@endif
        </label>
    @endif

    {{ $slot }}

    @if ($hint)
        <p class="v2-field__hint" @if ($for) id="{{ $for }}-hint" @endif>{{ $hint }}</p>
    @endif

    @if ($error !== '')
        <p class="v2-field__error" @if ($for) id="{{ $for }}-error" @endif role="alert">{{ $error }}</p>
    @endif
</div>
