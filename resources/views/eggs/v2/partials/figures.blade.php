{{-- About now, so these stay the same whatever the calendar shows --}}
<section class="dv2-panel" aria-label="{{ __('eggs_v2.figures.heading') }}">
    <dl class="ev2-facts ev2-figures">
        {{-- Hens are part of premium, so without them there is nothing to work it out from --}}
        @if ($figures['lay']['rate'] !== null || auth()->user()->isPremium())
            <div>
                <dt>{{ __('eggs_v2.figures.lay_rate') }}</dt>
                <dd>{{ $figures['lay']['rate'] === null ? '–' : $figures['lay']['rate'].'%' }}</dd>
                @if ($figures['lay']['hens'] === 0)
                    <dd class="ev2-facts__note"><a class="dv2-link" href="{{ route('app.batches.index') }}">{{ __('eggs_v2.figures.lay_setup') }}</a></dd>
                @endif
            </div>
        @endif
        <div>
            <dt>{{ __('eggs_v2.figures.saved') }}</dt>
            <dd>{{ \App\Support\Money::usd($figures['saved']) }}</dd>
        </div>
    </dl>
</section>
