<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4F46E5">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/images/pwa/apple-touch-icon.png">
    <title>{{ config('app.name', 'ChickenCare') }} — @yield('title', __('auth.guest.default_title'))</title>
    @hasSection('description')
        <meta name="description" content="@yield('description')">
    @endif
    <script>
        (function() {
            var t = document.cookie.match(/(?:^|; )theme=([^;]+)/)?.[1] || 'system';
            var d = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (t === 'dark' || (t === 'system' && d)) document.documentElement.classList.add('dark');
        })();
    </script>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    {{-- Full-content pages (the homepages among them) bring their own wrapper and are left alone --}}
    @hasSection('full-content')
        @yield('full-content')
        <x-ui.pwa-banner />
    @else
        <main class="ui-v2 v2-guest v2-auth">
            @yield('content')
        </main>
        <div class="ui-v2 ui-v2-portal">
            <x-ui.pwa-banner />
        </div>
    @endif
    {{-- history-cache.js forgets the pages saved for Back. Not on the offline page, which a
         signed-in user sees too. --}}
    @guest
        @unless (request()->routeIs('offline'))
            <span data-signed-out hidden></span>
        @endunless
    @endguest
</body>
</html>
