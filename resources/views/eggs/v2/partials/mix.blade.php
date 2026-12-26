<section class="dv2-panel ev2-mix" aria-labelledby="ev2-mix-title">
    <h2 class="dv2-title" id="ev2-mix-title">{{ __('eggs_v2.mix.heading') }}</h2>
    <p class="dv2-muted">{{ __('eggs_v2.mix.note', ['year' => $year['label']]) }}</p>

    <div class="ev2-mix__kinds">
        @foreach (['colors', 'sizes'] as $kind)
            @if ($mix[$kind] !== [])
                <div>
                    <h3>{{ __('eggs_v2.mix.'.$kind) }}</h3>
                    <ul>
                        @foreach ($mix[$kind] as $share)
                            <li>
                                <span class="ev2-mix__name">
                                    @if ($kind === 'colors')
                                        <i class="ev2-swatch ev2-swatch--{{ $share['key'] }}" aria-hidden="true"></i>
                                    @endif
                                    {{ __('eggs_v2.'.$kind.'.'.$share['key']) }}
                                </span>
                                <span class="ev2-mix__bar" aria-hidden="true"><span style="width: {{ $share['percent'] }}%"></span></span>
                                <span class="ev2-mix__eggs">{{ $number($share['eggs']) }} <span class="dv2-muted">{{ $share['percent'] }}%</span></span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </div>
</section>
