{{-- One choice: its name, what it comes to for this flock (`figure`, an Alpine expression) and
    when it is the right one. `note` (also an expression) adds what the keeper's own records say.
    The attributes go to the radio button. --}}
@props([
    'title',
    'when',
    'note' => null,
    'figure' => null,
    'image' => null,
    'suggested' => false,
])

<label @class(['vv2-pick', 'vv2-pick--pictured' => $image])>
    <input type="radio" {{ $attributes }}>
    @if ($image)
        <img src="{{ asset($image) }}" alt="" width="88" height="88">
    @endif
    <span class="vv2-pick__text">
        <span class="vv2-pick__title">{{ $title }}</span>
        @if ($figure)
            <b x-text="{{ $figure }}"></b>
        @endif
        <small>{{ $when }}</small>
        @if ($note)
            <small class="vv2-pick__note" x-text="{{ $note }}"></small>
        @endif
        @if ($suggested)
            <em>{{ __('ui_v2.viability.suggested') }}</em>
        @endif
    </span>
</label>
