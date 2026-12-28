<header class="lv2-nav" @keydown.escape.window="menuOpen = false">
    <div class="lv2-nav__inner">
        <a href="{{ route(request()->routeIs('landing.v2') ? 'landing.v2' : 'landing') }}" class="lv2-brand">
            <span class="lv2-brand__tile"><img src="{{ asset('images/cute-chicken-icon.webp') }}" alt="" width="40" height="49"></span>
            <span>ChickenCare</span>
        </a>

        <nav class="lv2-nav__links" :class="{ 'is-open': menuOpen }" id="lv2-menu" aria-label="{{ __('landing.nav.label') }}">
            <a href="#features" @click="menuOpen = false">{{ __('landing.nav.features') }}</a>
            <a href="#pricing" @click="menuOpen = false">{{ __('landing.nav.pricing') }}</a>
            <a href="{{ route('costs') }}">{{ __('landing.nav.costs') }}</a>
            @guest
                <a href="{{ route('login') }}">{{ __('landing.nav.login') }}</a>
            @endguest
        </nav>

        @auth
            <a href="{{ route('app.dashboard') }}" class="lv2-btn lv2-btn--small">{{ __('landing.nav.dashboard') }}</a>
        @else
            <a href="{{ route('register') }}" class="lv2-btn lv2-btn--small">{{ __('landing.nav.start') }}</a>
        @endauth

        @include('landing.v2.theme', ['class' => 'lv2-nav__theme'])
        @include('landing.v2.language', ['flag' => 'lv2-nav__flag'])

        <button type="button" class="lv2-nav__toggle" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen" aria-controls="lv2-menu" aria-label="{{ __('landing.nav.menu') }}">
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
                <path x-show="!menuOpen" d="M4 8h16M4 16h16"/>
                <path x-show="menuOpen" x-cloak d="M6 6l12 12M18 6L6 18"/>
            </svg>
        </button>
    </div>
</header>
