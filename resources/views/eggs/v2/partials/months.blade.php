@php($percent = $figures['months']['percent'])
<section class="dv2-panel ev2-compare" aria-labelledby="ev2-compare-title">
    <header>
        <h2 class="dv2-title" id="ev2-compare-title">{{ __('eggs_v2.figures.months') }}</h2>
        @if ($percent !== null)
            <span @class(['dv2-change', 'dv2-change--up' => $percent > 0, 'dv2-change--down' => $percent < 0])><span aria-hidden="true">{{ $percent > 0 ? '↗' : ($percent < 0 ? '↘' : '→') }}</span> {{ ($percent > 0 ? '+' : ($percent < 0 ? '−' : '')).$number(abs($percent)) }}%</span>
        @endif
    </header>
    <div class="ev2-compare__months">
        <p class="dv2-muted"><strong>{{ $number($figures['months']['previous']) }}</strong> {{ __('eggs_v2.figures.previous_month') }}</p>
        <span class="dv2-muted" aria-hidden="true">→</span>
        <p><strong>{{ $number($figures['months']['current']) }}</strong> {{ __('eggs_v2.figures.this_month') }}</p>
    </div>
</section>
