<section class="lv2-hero">
    <div class="lv2-hero__copy">
        <h1>
            Know what your chickens
            <span class="lv2-underline">really cost.
                <svg viewBox="0 0 240 12" preserveAspectRatio="none" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" aria-hidden="true"><path d="M4 8 C50 2, 100 12, 150 4 C190 -2, 220 8, 236 4"/></svg>
            </span>
        </h1>
        <div class="lv2-hero__pitch">
            <p class="lv2-hero__lead">Log your eggs, feed and spending. ChickenCare does the sums.</p>

            <div class="lv2-hero__cta">
                @auth
                    <a href="{{ route('app.dashboard') }}" class="lv2-btn">Go to my dashboard</a>
                @else
                    <a href="{{ route('register') }}" class="lv2-btn">Start free</a>
                    <span>No credit card required</span>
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
            <img class="lv2-app__screen" src="{{ asset('images/v2/app-dashboard.webp') }}" alt="ChickenCare dashboard with this week's eggs, the month's balance, the flock and today's egg count" width="1860" height="835" fetchpriority="high">
        </div>
        <div class="lv2-app__phone">
            <img src="{{ asset('images/v2/app-phone.webp') }}" alt="ChickenCare savings screen on a phone: 1,830 eggs, $640.50 saved, $323.00 invested, $317.50 net savings" width="702" height="1519">
        </div>
    </div>
</section>
