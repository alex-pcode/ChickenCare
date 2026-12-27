@php
    $menuLinks = [
        ['route' => 'app.dashboard.v2', 'pattern' => ['app.dashboard', 'app.dashboard.v2'], 'label' => __('navigation.menu.dashboard'), 'icon' => 'images/v2/nav-dashboard.webp'],
        ['route' => 'app.eggs.v2', 'pattern' => 'app.eggs.*', 'label' => __('navigation.menu.eggs'), 'icon' => 'images/v2/nav-eggs.webp'],
        ['route' => 'app.account.index', 'pattern' => 'app.account.*', 'label' => __('navigation.menu.account'), 'icon' => 'images/v2/nav-account.webp'],
    ];

    $premiumLinks = [
        ['route' => 'app.flock.index', 'pattern' => 'app.flock.*', 'label' => __('navigation.premium.flock'), 'icon' => 'images/v2/nav-flock.webp'],
        ['route' => 'app.batches.index', 'pattern' => 'app.batches.*', 'label' => __('navigation.premium.batches'), 'icon' => 'images/v2/nav-batches.webp'],
        ['route' => 'app.crm.index', 'pattern' => 'app.crm.*', 'label' => __('navigation.premium.crm'), 'icon' => 'images/v2/nav-crm.webp'],
        ['route' => 'app.expenses.index', 'pattern' => 'app.expenses.*', 'label' => __('navigation.premium.expenses'), 'icon' => 'images/v2/nav-expenses.webp'],
        ['route' => 'app.feed.index', 'pattern' => 'app.feed.*', 'label' => __('navigation.premium.feed'), 'icon' => 'images/v2/nav-feed.webp'],
        ['route' => 'app.savings.index', 'pattern' => 'app.savings.*', 'label' => auth()->user()->savingsPageName(), 'label_id' => 'sidebar-savings-name', 'icon' => 'images/v2/nav-savings.webp'],
        ['route' => 'app.viability.index', 'pattern' => 'app.viability.*', 'label' => __('navigation.premium.viability'), 'icon' => 'images/v2/nav-viability.webp'],
    ];
@endphp

<aside class="sidebar" x-data="{ open: false }" :class="{ 'sidebar--open': open }"
       @toggle-sidebar.window="open = !open" @keydown.escape.window="open = false">

    <div class="sidebar-overlay" :class="{ 'sidebar-overlay--visible': open }" @click="open = false"></div>

    <div class="sidebar__brand">
        <img src="{{ asset('images/cute-chicken-icon.webp') }}" class="sidebar__brand-icon" alt="ChickenCare" width="40" height="40" />
        <div>
            <h1 class="sidebar__brand-title">ChickenCare</h1>
            <p class="sidebar__brand-subtitle">{{ __('navigation.brand.tagline') }}</p>
        </div>
    </div>

    <nav class="sidebar__nav" role="navigation" aria-label="{{ __('navigation.aria.main') }}">
        {{-- Free tier — always visible --}}
        <span class="sidebar__section-label">{{ __('navigation.menu.section') }}</span>

        @foreach($menuLinks as $link)
            @if(Route::has($link['route']))
            <a href="{{ route($link['route']) }}"
               class="sidebar__link {{ request()->routeIs($link['pattern']) ? 'sidebar__link--active' : '' }}"
               @if(request()->routeIs($link['pattern'])) aria-current="page" @endif>
                <img src="{{ asset($link['icon']) }}" class="sidebar__icon-img" alt="" aria-hidden="true" width="28" height="28" />
                {{ $link['label'] }}
            </a>
            @else
            <span class="sidebar__link" aria-disabled="true">
                <img src="{{ asset($link['icon']) }}" class="sidebar__icon-img" alt="" aria-hidden="true" width="28" height="28" />
                {{ $link['label'] }}
            </span>
            @endif
        @endforeach

        {{-- Premium tier — conditionally rendered --}}
        @if(auth()->user()->isPremium())
        <span class="sidebar__section-label">{{ __('navigation.premium.section') }}</span>

        @foreach($premiumLinks as $link)
            @if(Route::has($link['route']))
            <a href="{{ route($link['route']) }}"
               class="sidebar__link {{ request()->routeIs($link['pattern']) ? 'sidebar__link--active' : '' }}"
               @if(request()->routeIs($link['pattern'])) aria-current="page" @endif>
                <img src="{{ asset($link['icon']) }}" class="sidebar__icon-img" alt="" aria-hidden="true" width="28" height="28" />
                <span @isset($link['label_id']) id="{{ $link['label_id'] }}" @endisset>{{ $link['label'] }}</span>
            </a>
            @else
            <span class="sidebar__link" aria-disabled="true">
                <img src="{{ asset($link['icon']) }}" class="sidebar__icon-img" alt="" aria-hidden="true" width="28" height="28" />
                {{ $link['label'] }}
            </span>
            @endif
        @endforeach
        @endif

        <img src="{{ asset('images/cute-chicken-icon.webp') }}" class="sidebar__nav-icon" alt="" aria-hidden="true" width="96" height="96" />
    </nav>

    <div class="sidebar__footer">
        <div class="sidebar__user-card">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
            <div>
                <span class="sidebar__user-email">{{ Str::limit(auth()->user()->email, 20) }}</span>
                <span class="sidebar__user-greeting">{{ __('navigation.sidebar.welcome_back') }}</span>
            </div>
        </div>

        <div class="sidebar__theme">
            <span class="sidebar__section-label" style="padding-left: 0;">{{ __('navigation.sidebar.theme') }}</span>
            <x-ui.theme-toggle />
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sidebar__logout-btn">
                {{ __('navigation.sidebar.logout', ['name' => Str::before(auth()->user()->email, '@')]) }}
            </button>
        </form>
    </div>
</aside>
