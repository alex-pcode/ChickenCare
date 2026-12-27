@php
    $primaryLinks = [
        ['route' => 'app.dashboard.v2', 'pattern' => ['app.dashboard', 'app.dashboard.v2'], 'label' => __('navigation.menu.dashboard'), 'icon' => 'images/v2/nav-dashboard.webp'],
        ['route' => 'app.eggs.v2', 'pattern' => 'app.eggs.*', 'label' => __('navigation.menu.eggs'), 'icon' => 'images/v2/nav-eggs.webp'],
    ];

    $premiumPrimaryLinks = [
        ['route' => 'app.crm.index', 'pattern' => 'app.crm.*', 'label' => __('navigation.premium.crm'), 'icon' => 'images/v2/nav-crm.webp'],
        ['route' => 'app.expenses.index', 'pattern' => 'app.expenses.*', 'label' => __('navigation.premium.expenses'), 'icon' => 'images/v2/nav-expenses.webp'],
    ];

    $secondaryLinks = [
        ['route' => 'app.flock.index', 'pattern' => 'app.flock.*', 'label' => __('navigation.premium.flock'), 'icon' => 'images/v2/nav-flock.webp'],
        ['route' => 'app.batches.index', 'pattern' => 'app.batches.*', 'label' => __('navigation.premium.batches'), 'icon' => 'images/v2/nav-batches.webp'],
        ['route' => 'app.feed.index', 'pattern' => 'app.feed.*', 'label' => __('navigation.premium.feed'), 'icon' => 'images/v2/nav-feed.webp'],
        ['route' => 'app.savings.index', 'pattern' => 'app.savings.*', 'label' => auth()->user()->savingsPageName(), 'label_id' => 'dock-savings-name', 'icon' => 'images/v2/nav-savings.webp'],
        ['route' => 'app.viability.index', 'pattern' => 'app.viability.*', 'label' => __('navigation.premium.viability'), 'icon' => 'images/v2/nav-viability.webp'],
        ['route' => 'app.account.index', 'pattern' => 'app.account.*', 'label' => __('navigation.menu.account'), 'icon' => 'images/v2/nav-account.webp'],
    ];

    $isPremium = auth()->user()->isPremium();
    $dockLinks = $isPremium ? array_merge($primaryLinks, $premiumPrimaryLinks) : $primaryLinks;
    $hasSecondary = $isPremium && count($secondaryLinks) > 0;
@endphp

<nav class="mobile-dock" role="navigation" aria-label="{{ __('navigation.aria.mobile') }}" x-data>
    <div class="mobile-dock__bar">
        @foreach($dockLinks as $link)
            @if(Route::has($link['route']))
            <a href="{{ route($link['route']) }}"
               class="mobile-dock__item {{ request()->routeIs($link['pattern']) ? 'mobile-dock__item--active' : '' }}"
               @if(request()->routeIs($link['pattern'])) aria-current="page" @endif>
                <img src="{{ asset($link['icon']) }}" class="mobile-dock__icon" alt="" aria-hidden="true" width="28" height="28">
                <span class="mobile-dock__label">{{ $link['label'] }}</span>
            </a>
            @endif
        @endforeach

        @if($hasSecondary)
        <button @click="$dispatch('mobile-dock-more-open')" class="mobile-dock__item" aria-label="{{ __('navigation.mobile.more_options_button') }}">
            <span class="mobile-dock__emoji" role="img" aria-hidden="true">⋯</span>
            <span class="mobile-dock__label">{{ __('navigation.mobile.more') }}</span>
        </button>
        @endif
    </div>

    {{-- Overflow sheet --}}
    @if($hasSecondary)
    <template x-teleport="body">
        <div class="mobile-dock-sheet ui-v2" x-data="{ moreOpen: false }" x-on:mobile-dock-more-open.window="moreOpen = true" x-show="moreOpen" x-cloak
             @keydown.escape.window="moreOpen = false">
            <div class="mobile-dock-sheet__overlay" @click="moreOpen = false"
                 x-show="moreOpen" x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

            <div class="mobile-dock-sheet__panel"
                 x-show="moreOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full">
                <div class="mobile-dock-sheet__header">
                    <h3 class="mobile-dock-sheet__title">{{ __('navigation.mobile.more_options') }}</h3>
                    <button @click="moreOpen = false" class="mobile-dock-sheet__close" aria-label="{{ __('navigation.mobile.close_menu') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>
                <div class="mobile-dock-sheet__grid">
                    @foreach($secondaryLinks as $link)
                        @if(Route::has($link['route']))
                        <a href="{{ route($link['route']) }}"
                           class="mobile-dock-sheet__item {{ request()->routeIs($link['pattern']) ? 'mobile-dock-sheet__item--active' : '' }}"
                           @if(request()->routeIs($link['pattern'])) aria-current="page" @endif>
                            <img src="{{ asset($link['icon']) }}" class="mobile-dock-sheet__icon" alt="" aria-hidden="true" width="28" height="28">
                            <span @isset($link['label_id']) id="{{ $link['label_id'] }}" @endisset>{{ $link['label'] }}</span>
                        </a>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </template>
    @endif
</nav>
