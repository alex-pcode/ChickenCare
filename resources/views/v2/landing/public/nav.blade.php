<header class="pv2-nav" x-data="{ open: false }" x-on:keydown.escape.window="open = false">
    <a href="{{ url('/') }}" class="pv2-brand">
        <img src="{{ asset('images/cute-chicken-icon.webp') }}" alt="" width="32" height="39">
        <span>ChickenCare</span>
    </a>

    <button type="button" class="pv2-nav__toggle" x-on:click="open = !open" x-bind:aria-expanded="open" aria-expanded="false" aria-controls="pv2-menu" aria-label="{{ __('ui_v2.public.nav.toggle') }}">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
            <path x-show="!open" d="M4 7h16M4 12h16M4 17h16"/>
            <path x-show="open" x-cloak d="M6 6l12 12M18 6L6 18"/>
        </svg>
    </button>

    <div class="pv2-nav__menu" id="pv2-menu" x-bind:class="{ 'is-open': open }">
        <nav>
            <a href="{{ route('landing') }}#features">{{ __('ui_v2.public.nav.features') }}</a>
            <a href="{{ route('landing') }}#pricing">{{ __('ui_v2.public.nav.pricing') }}</a>
            <a href="{{ route('costs') }}" @if (request()->routeIs('costs')) aria-current="page" @endif>{{ __('ui_v2.public.nav.costs') }}</a>
        </nav>

        <div class="pv2-nav__auth">
            @auth
                <x-v2.button variant="violet" size="small" :href="route('app.dashboard')">{{ __('ui_v2.public.nav.dashboard') }}</x-v2.button>
            @else
                <x-v2.button variant="quiet" size="small" :href="route('login')">{{ __('ui_v2.public.nav.login') }}</x-v2.button>
                <x-v2.button variant="violet" size="small" :href="route('register')">{{ __('ui_v2.public.nav.start') }}</x-v2.button>
            @endauth
        </div>
    </div>

    @include('landing.v2.theme', ['class' => 'pv2-nav__theme'])
    @include('landing.v2.language', ['flag' => 'pv2-nav__flag'])
</header>
