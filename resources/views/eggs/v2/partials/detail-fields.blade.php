<fieldset>
    <legend>{{ __('eggs_v2.groups.size') }}</legend>
    <div class="ev2-chips">
        @foreach (['', 'small', 'medium', 'large', 'extra-large', 'jumbo'] as $size)
            <label class="ev2-chip">
                <input type="radio" name="size" value="{{ $size }}" @checked(($group?->size ?? '') === $size)>
                <span>{{ $size === '' ? __('eggs_v2.groups.not_set') : __('eggs_v2.sizes.'.$size) }}</span>
            </label>
        @endforeach
    </div>
</fieldset>

<fieldset>
    <legend>{{ __('eggs_v2.groups.color') }}</legend>
    <div class="ev2-chips">
        @foreach (['', 'white', 'cream', 'brown', 'speckled', 'blue', 'green'] as $color)
            <label class="ev2-chip">
                <input type="radio" name="color" value="{{ $color }}" @checked(($group?->color ?? '') === $color)>
                <span>
                    @if ($color !== '')
                        <i class="ev2-swatch ev2-swatch--{{ $color }}" aria-hidden="true"></i>
                    @endif
                    {{ $color === '' ? __('eggs_v2.groups.not_set') : __('eggs_v2.colors.'.$color) }}
                </span>
            </label>
        @endforeach
    </div>
</fieldset>

<div>
    <label for="{{ $prefix }}-notes">{{ __('eggs_v2.groups.note') }}</label>
    <input class="ev2-input" id="{{ $prefix }}-notes" type="text" name="notes" maxlength="1000" value="{{ $group?->notes }}" placeholder="{{ __('eggs_v2.groups.note_example') }}">
</div>
