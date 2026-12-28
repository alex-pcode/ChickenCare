@php
    $shots = [
        'savings' => ['desktop' => asset('images/v2/full-savings-desktop.webp'), 'mobile' => asset('images/v2/full-savings-mobile.webp')],
        'expenses' => ['desktop' => asset('images/v2/full-expenses-desktop.webp'), 'mobile' => asset('images/v2/full-expenses-mobile.webp')],
        'feed' => ['desktop' => asset('images/v2/full-feed-desktop.webp'), 'mobile' => asset('images/v2/full-feed-mobile.webp')],
        'flock' => ['desktop' => asset('images/v2/full-flock-desktop.webp'), 'mobile' => asset('images/v2/full-flock-mobile.webp')],
        'sales' => ['desktop' => asset('images/v2/full-sales-desktop.webp'), 'mobile' => asset('images/v2/full-sales-mobile.webp')],
    ];
    $open = function (string $key) use ($shots): string {
        $screen = __("landing.features.{$key}.screen");
        $words = Js::from(['alt' => __('landing.features.screen_alt', ['screen' => $screen]), 'title' => $screen]);

        return '$dispatch(\'open-fullscreen\', { src: window.innerWidth < 768 ? \''.$shots[$key]['mobile'].'\' : \''.$shots[$key]['desktop'].'\', ...'.$words.' })';
    };
@endphp

<section id="features" class="lv2-features">
    <div class="lv2-wrap">
        <h2 class="lv2-title">{{ __('landing.features.title') }}</h2>

        <div class="lv2-bento">
            <article class="lv2-card lv2-card--savings">
                <div class="lv2-card__copy">
                    <h3>{{ __('landing.features.savings.title') }}</h3>
                    <p>{{ __('landing.features.savings.text') }}</p>
                </div>
                <button type="button" class="lv2-shot" @click="{{ $open('savings') }}" aria-label="{{ __('landing.features.open', ['screen' => __('landing.features.savings.screen')]) }}">
                    <picture>
                        <source media="(max-width: 767px)" srcset="{{ asset('images/v2/shot-savings-sm.webp') }}" width="640" height="627">
                        <img src="{{ asset('images/v2/shot-savings.webp') }}" alt="{{ __('landing.features.savings.alt') }}" width="1752" height="303" loading="lazy">
                    </picture>
                </button>
            </article>

            <article class="lv2-card lv2-card--expenses">
                <div class="lv2-card__copy">
                    <h3>{{ __('landing.features.expenses.title') }}</h3>
                    <p>{{ __('landing.features.expenses.text') }}</p>
                </div>
                <button type="button" class="lv2-shot" @click="{{ $open('expenses') }}" aria-label="{{ __('landing.features.open', ['screen' => __('landing.features.expenses.screen')]) }}">
                    <picture>
                        <source media="(max-width: 767px)" srcset="{{ asset('images/v2/shot-expenses-sm.webp') }}" width="640" height="817">
                        <img src="{{ asset('images/v2/shot-expenses.webp') }}" alt="{{ __('landing.features.expenses.alt') }}" width="1108" height="761" loading="lazy">
                    </picture>
                </button>
            </article>

            <article class="lv2-card lv2-card--flock">
                <img class="lv2-card__coop" src="{{ asset('images/v2/coop.webp') }}" alt="" width="810" height="760" loading="lazy">
                <div class="lv2-card__copy">
                    <h3>{{ __('landing.features.flock.title') }}</h3>
                    <p>{{ __('landing.features.flock.text') }}</p>
                </div>
                <button type="button" class="lv2-shot" @click="{{ $open('flock') }}" aria-label="{{ __('landing.features.open', ['screen' => __('landing.features.flock.screen')]) }}">
                    <picture>
                        <source media="(max-width: 767px)" srcset="{{ asset('images/v2/shot-flock-sm.webp') }}" width="640" height="503">
                        <img src="{{ asset('images/v2/shot-flock.webp') }}" alt="{{ __('landing.features.flock.alt') }}" width="1200" height="485" loading="lazy">
                    </picture>
                </button>
            </article>

            <article class="lv2-card lv2-card--feed">
                <div class="lv2-card__copy">
                    <h3>{{ __('landing.features.feed.title') }}</h3>
                    <p>{{ __('landing.features.feed.text') }}</p>
                </div>
                <button type="button" class="lv2-shot" @click="{{ $open('feed') }}" aria-label="{{ __('landing.features.open', ['screen' => __('landing.features.feed.screen')]) }}">
                    <picture>
                        <source media="(max-width: 767px)" srcset="{{ asset('images/v2/shot-feed-sm.webp') }}" width="640" height="557">
                        <img src="{{ asset('images/v2/shot-feed.webp') }}" alt="{{ __('landing.features.feed.alt') }}" width="1286" height="565" loading="lazy">
                    </picture>
                </button>
            </article>

            <article class="lv2-card lv2-card--sales">
                <div class="lv2-card__copy">
                    <h3>{{ __('landing.features.sales.title') }}</h3>
                    <p>{{ __('landing.features.sales.text') }}</p>
                </div>
                <button type="button" class="lv2-shot" @click="{{ $open('sales') }}" aria-label="{{ __('landing.features.open', ['screen' => __('landing.features.sales.screen')]) }}">
                    <picture>
                        <source media="(max-width: 767px)" srcset="{{ asset('images/v2/shot-sales-sm.webp') }}" width="640" height="676">
                        <img src="{{ asset('images/v2/shot-sales.webp') }}" alt="{{ __('landing.features.sales.alt') }}" width="1108" height="558" loading="lazy">
                    </picture>
                </button>
            </article>
        </div>
    </div>
</section>
