@extends('layouts.guest')

@section('title', __('ui.pwa.offline_title'))

@section('full-content')
    {{-- Shown with no network, possibly before any stylesheet was ever saved: everything it needs is here --}}
    <style>
        [x-cloak] { display: none !important; }
        body { margin: 0; background: #f7f6ff; }
        .dark body { background: #120e2b; }
        .v2-offline { box-sizing: border-box; display: grid; place-items: center; min-height: 100vh; min-height: 100dvh; padding: 1rem; font-family: Fraunces, Georgia, serif; line-height: 1.45; }
        .v2-offline__card { box-sizing: border-box; width: 100%; max-width: 28rem; overflow: hidden; border-radius: 1.75rem; background: #fff; color: #1a1440; text-align: center; }
        .dark .v2-offline__card { background: #1e1844; color: #f1efff; }
        .v2-offline h1 { margin: 0; padding: 2rem 1.5rem; background: #4f46e5; color: #fff; font-size: 1.75rem; line-height: 1.15; overflow-wrap: break-word; }
        .v2-offline p { margin: 0; padding: 1.5rem 1.5rem 0; font-size: 1.0625rem; }
        .v2-offline a { display: inline-flex; align-items: center; justify-content: center; box-sizing: border-box; min-height: 3.5rem; margin: 1.5rem; padding: .75rem 1.75rem; border-radius: 999px; background: #ffc83d; box-shadow: 0 4px 0 #c98a00; color: #1a1440; font-size: 1.125rem; font-weight: 700; text-decoration: none; }
        .v2-offline a:focus-visible { outline: 3px solid #4f46e5; outline-offset: 3px; }
        .dark .v2-offline a:focus-visible { outline-color: #a5a0ff; }
    </style>
    <main class="v2-offline">
        <section class="v2-offline__card">
            <h1>{{ __('ui.pwa.offline_title') }}</h1>
            <p>{{ __('ui.pwa.offline_message') }}</p>
            <a href="{{ route('landing') }}">{{ __('ui.pwa.back_home') }}</a>
        </section>
    </main>
@endsection
