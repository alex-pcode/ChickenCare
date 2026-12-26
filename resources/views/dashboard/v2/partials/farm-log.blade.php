<section class="dv2-panel" aria-labelledby="dv2-log-title">
    <h2 class="dv2-title" id="dv2-log-title">{{ __('dashboard_v2.log.heading') }}</h2>
    @if ($farmLog->isEmpty())
        <p class="dv2-muted">{{ __('dashboard_v2.log.empty') }}</p>
    @else
        <ul class="dv2-log">
            @foreach ($farmLog as $item)
                <li>
                    <a href="{{ $item['href'] }}">
                        <span class="dv2-log__text">{{ $item['text'] }}</span>
                        @if ($item['amount'])
                            <span class="dv2-log__amount">{{ $item['amount'] }}</span>
                        @endif
                        <span class="dv2-log__meta">
                            <time datetime="{{ $item['date']->toDateString() }}">{{ match (true) {
                                $item['date']->isToday() => __('dashboard_v2.log.today'),
                                $item['date']->isYesterday() => __('dashboard_v2.log.yesterday'),
                                default => $item['date']->translatedFormat(__($item['date']->isCurrentYear() ? 'dashboard_v2.dates.short' : 'dashboard_v2.dates.short_year')),
                            } }}</time>@if ($item['note']), {{ $item['note'] }}@endif
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
