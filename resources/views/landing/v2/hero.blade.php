<section class="lv2-hero">
    <div class="lv2-hero__copy">
        <h1>
            {{ __('landing.hero.headline') }}
            <span class="lv2-underline">{{ __('landing.hero.headline_end') }}
                <svg viewBox="0 0 240 12" preserveAspectRatio="none" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" aria-hidden="true"><path d="M4 8 C50 2, 100 12, 150 4 C190 -2, 220 8, 236 4"/></svg>
            </span>
        </h1>
        <div class="lv2-hero__pitch">
            <p class="lv2-hero__lead">{{ __('landing.hero.lead') }}</p>

            <div class="lv2-hero__cta">
                @auth
                    <a href="{{ route('app.dashboard') }}" class="lv2-btn">{{ __('landing.to_dashboard') }}</a>
                @else
                    <a href="{{ route('register') }}" class="lv2-btn">{{ __('landing.start') }}</a>
                    <span>{{ __('landing.no_card') }}</span>
                @endauth
            </div>
        </div>
    </div>

    <div class="lv2-app">
        <div class="lv2-app__window">
            <div class="lv2-app__hens" aria-hidden="true">
                <img src="{{ asset('images/v2/hen-happy-sm.webp') }}" alt="" width="149" height="240">
                <img src="{{ asset('images/v2/hen-notes-sm.webp') }}" alt="" width="159" height="240">
                <img src="{{ asset('images/v2/hen-happy-sm.webp') }}" alt="" width="149" height="240">
            </div>
            <img class="lv2-app__screen" src="{{ asset('images/v2/app-dashboard.webp') }}" alt="{{ __('landing.hero.dashboard_alt') }}" width="1860" height="835" fetchpriority="high">
        </div>
        <div class="lv2-app__phone">
            <img src="{{ asset('images/v2/app-phone.webp') }}" alt="{{ __('landing.hero.phone_alt') }}" width="702" height="1519">
        </div>
    </div>
</section>
