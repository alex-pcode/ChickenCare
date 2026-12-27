@php
    $headline = match (true) {
        $money['earned'] == 0 && $money['spent'] == 0 => 'quiet',
        $money['balance'] > 0 => 'ahead',
        $money['balance'] < 0 => 'behind',
        default => 'even',
    };
@endphp
<section class="dv2-panel" id="dv2-money" aria-labelledby="dv2-money-title">
    @if (! $money['hasHistory'])
        <div class="dv2-empty">
            <img src="{{ asset('images/v2/hen-wallet-sm.webp') }}" alt="" height="240" loading="lazy">
            <div>
                @if ($money['unpaidCount'] > 0)
                    <h2 class="dv2-title" id="dv2-money-title">{{ trans_choice('dashboard_v2.money.unpaid_heading', $money['unpaidCount']) }}</h2>
                    <p>{{ __('dashboard_v2.money.unpaid_text', ['amount' => \App\Support\Money::usd($money['unpaidAmount'])]) }}</p>
                @else
                    <h2 class="dv2-title" id="dv2-money-title">{{ __('dashboard_v2.money.quiet', ['month' => str($money['month'])->ucfirst()]) }}</h2>
                    <p>{{ __('dashboard_v2.money.empty_text') }}</p>
                @endif
                <a class="dv2-link" href="{{ route('app.crm.index') }}{{ $money['unpaidCount'] > 0 ? '#crm-owed' : '' }}">{{ __($money['unpaidCount'] > 0 ? 'dashboard_v2.money.see_sales' : 'dashboard_v2.money.add_sale') }}</a>
                <a class="dv2-link" href="{{ route('app.expenses.index') }}">{{ __('dashboard_v2.money.add_expense') }}</a>
            </div>
        </div>
    @else
        <h2 class="dv2-title" id="dv2-money-title">{{ __('dashboard_v2.money.'.$headline, [
            'amount' => \App\Support\Money::usd(abs($money['balance'])),
            'month' => str($money['month'])->ucfirst(),
        ]) }}</h2>

        <div class="dv2-money">
            <dl class="dv2-ledger">
                <div>
                    <dt><span class="dv2-key dv2-key--earned">{{ __('dashboard_v2.money.earned') }}</span></dt>
                    <dd>@usd($money['earned'])</dd>
                </div>
                <div>
                    <dt><span class="dv2-key dv2-key--spent">{{ __('dashboard_v2.money.spent') }}</span></dt>
                    <dd>@usd($money['spent'])</dd>
                </div>
                @if ($money['unpaidCount'] > 0)
                    <div>
                        <dt>{{ __('dashboard_v2.money.unpaid') }}
                            <a class="dv2-link" href="{{ route('app.crm.index') }}#crm-owed">{{ trans_choice('dashboard_v2.money.unpaid_sales', $money['unpaidCount']) }}</a></dt>
                        <dd>@usd($money['unpaidAmount'])</dd>
                    </div>
                @endif
                <div>
                    <dt>{{ __('dashboard_v2.money.egg_value') }}
                        <span class="dv2-muted">{{ __('dashboard_v2.money.egg_price', ['price' => \App\Support\Money::usd($money['eggPrice'])]) }}</span></dt>
                    <dd>@usd($money['eggValue'])</dd>
                </div>
                @if ($money['freeEggs'] > 0)
                    <div>
                        <dt>{{ __('dashboard_v2.money.free_eggs') }}</dt>
                        <dd>{{ trans_choice('dashboard_v2.money.eggs', $money['freeEggs']) }}</dd>
                    </div>
                @endif
            </dl>

            <div class="dv2-plot dv2-plot--money" aria-hidden="true">
                @foreach ($money['ticks'] as $tick)
                    <span class="dv2-plot__tick" style="bottom: {{ $tick / max($money['ticks']) * 100 }}%">${{ number_format($tick) }}</span>
                @endforeach
                <div class="dv2-plot__bars">
                    @foreach ($money['months'] as $month)
                        <span class="dv2-bar dv2-bar--pair" data-tip="{{ __('dashboard_v2.money.tip', [
                            'month' => str($month['name'])->ucfirst(),
                            'earned' => \App\Support\Money::usd($month['earned']),
                            'spent' => \App\Support\Money::usd($month['spent']),
                        ]) }}">
                            <span class="dv2-bar__fill dv2-bar__fill--earned" style="height: {{ $month['earnedHeight'] }}%"></span>
                            <span class="dv2-bar__fill dv2-bar__fill--spent" style="height: {{ $month['spentHeight'] }}%"></span>
                        </span>
                    @endforeach
                </div>
                <div class="dv2-plot__dates">
                    @foreach ($money['months'] as $month)
                        <span style="left: {{ ($loop->index + 0.5) / $loop->count * 100 }}%">{{ str($month['label'])->ucfirst() }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="dv2-sr">
            <table>
                <caption>{{ __('dashboard_v2.money.chart_caption') }}</caption>
                <thead><tr><th scope="col">{{ __('dashboard_v2.money.month') }}</th><th scope="col">{{ __('dashboard_v2.money.earned') }}</th><th scope="col">{{ __('dashboard_v2.money.spent') }}</th></tr></thead>
                <tbody>
                    @foreach ($money['months'] as $month)
                        <tr><th scope="row">{{ $month['name'] }}</th><td>@usd($month['earned'])</td><td>@usd($month['spent'])</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
