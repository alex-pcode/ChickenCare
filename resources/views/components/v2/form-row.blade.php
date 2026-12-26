@props(['cols' => 2])

<div {{ $attributes->class(['v2-form-row', 'v2-form-row--'.$cols]) }}>
    {{ $slot }}
</div>
