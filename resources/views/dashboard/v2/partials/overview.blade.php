@php
    $today = $days[count($days) - 1];
    $number = fn (float|int $value): string => \Illuminate\Support\Number::format($value, maxPrecision: 1, locale: app()->getLocale());

    $status = match (true) {
        $lastEntry === null => __('dashboard_v2.overview.welcome'),
        $today['total'] === null => __('dashboard_v2.overview.eggs_waiting'),
        $today['total'] === 0 => __('dashboard_v2.overview.eggs_none'),
        default => trans_choice('dashboard_v2.overview.eggs_in', $today['total']),
    };

    $eggFact = fn (string $label, array $period): array => [
        'label' => $label,
        'value' => $number($period['eggs']),
        'note' => $period['days'] > 0
            ? __('dashboard_v2.overview.a_day', ['average' => $number($period['average'])])
            : __('dashboard_v2.overview.not_logged'),
        'href' => route('app.eggs.v2'),
    ];

    // In order of interest. The last two fill in for facts that don't apply.
    $facts = collect([
        $lastEntry ? $eggFact(__('dashboard_v2.overview.week_eggs'), $overview['week']) : null,
        $money && $money['hasHistory'] ? [
            'label' => __('dashboard_v2.overview.money', ['month' => str($money['month'])->ucfirst()]),
            'value' => ($money['balance'] < 0 ? '−' : ($money['balance'] > 0 ? '+' : '')).\App\Support\Money::usd(abs($money['balance'])),
            'note' => __('dashboard_v2.overview.money_note'),
            'href' => '#dv2-money',
        ] : null,
        $overview['flock'] && $overview['flock']['birds'] > 0 ? [
            'label' => __('dashboard_v2.overview.flock'),
            'value' => $number($overview['flock']['birds']),
            'note' => trans_choice('dashboard_v2.overview.hens', $overview['flock']['hens']),
            'href' => route('app.batches.index'),
        ] : null,
        $money && $money['unpaidCount'] > 0 ? [
            'label' => __('dashboard_v2.overview.unpaid'),
            'value' => \App\Support\Money::usd($money['unpaidAmount']),
            'note' => trans_choice('dashboard_v2.money.unpaid_sales', $money['unpaidCount']),
            'href' => route('app.crm.index').'#crm-owed',
        ] : null,
        $lastEntry ? $eggFact(__('dashboard_v2.overview.month_eggs'), $overview['month']) : null,
        $lastEntry ? [
            'label' => __('dashboard_v2.overview.year_eggs', ['year' => $year['label']]),
            'value' => $number($year['eggs']),
            'note' => $year['goal'] > 0 ? __('dashboard_v2.overview.of_goal', ['goal' => $number($year['goal'])]) : null,
            'href' => route('app.eggs.v2'),
        ] : null,
    ])->filter()->take(4);
@endphp

<section class="dv2-overview" aria-labelledby="dv2-overview-title">
    <div class="dv2-overview__top">
        <p class="dv2-overview__date">{{ str(now()->translatedFormat(__('dashboard_v2.dates.today')))->ucfirst() }}</p>
        <h2 class="dv2-overview__title" id="dv2-overview-title">{{ $firstName !== ''
            ? __('dashboard_v2.overview.title', ['name' => $firstName])
            : __('dashboard_v2.overview.title_no_name') }}</h2>
        <p class="dv2-overview__status">
            <span>{{ $status }}</span>
            @if ($today['total'] === null)
                <a class="dv2-btn dv2-btn--small" href="#dv2-logger">{{ __('dashboard_v2.overview.log_eggs') }}</a>
            @endif
        </p>
        <img class="dv2-overview__hen" src="{{ asset('images/cute-chicken-waving-still.webp') }}" alt="" width="400" height="400"
             x-data x-init="waveHello($el, '{{ asset('images/cute-chicken-waving-.webp') }}', @js($playWelcomeAnimation ?? false))">
    </div>

    @if ($facts->isNotEmpty())
        <ul class="dv2-facts">
            @foreach ($facts as $fact)
                <li>
                    <a href="{{ $fact['href'] }}">
                        <span class="dv2-facts__label">{{ $fact['label'] }}</span>
                        <span class="dv2-facts__value">{{ $fact['value'] }}</span>
                        <span class="dv2-facts__note">{{ $fact['note'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
