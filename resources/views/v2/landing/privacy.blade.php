@extends('layouts.guest')

@section('title', __('privacy.meta.title'))

@php
    // Reuse the homepage mascot icons, one per pledge card (cycles if fewer).
    $pledgeIcons = [
        'cute-chicken-sidelook-icon.webp',
        'cute-chicken-wallet-icon.webp',
        'cute-chicken-thought-bubble-icon.webp',
        'cute-chicken-dont-know-icon.webp',
        'cute-chicken-interview-icon.webp',
        'cute-chicken-family-icon.webp',
    ];
@endphp

@section('full-content')
<div class="ui-v2 v2-guest pv2">
    @include('landing.public.nav')

    <main>
        <section class="v2-panel pv2-hero pv2-hero--image" aria-labelledby="pv2-title">
            <div>
                <p class="pv2-hero__eyebrow">{{ __('privacy.hero.eyebrow') }}</p>
                <h1 id="pv2-title">{{ __('privacy.hero.headline') }} {{ __('privacy.hero.headline_accent') }}</h1>
                <p>{{ __('privacy.hero.sub') }}</p>
                <p class="pv2-hero__updated">{{ __('privacy.meta.updated') }}</p>
            </div>
            <img src="{{ asset('images/cute%20chicken%20paddlock%20icon.webp') }}" alt="{{ __('ui_v2.public.padlock_alt') }}" class="v2-motion-entrance" width="240" height="240">
        </section>

        <section class="pv2-section" aria-labelledby="pv2-pledges">
            <h2 id="pv2-pledges" class="pv2-title">{{ __('privacy.pledges.heading') }}</h2>
            <p class="pv2-sub">{{ __('privacy.pledges.sub') }}</p>

            <div class="pv2-pledges">
                @foreach (__('privacy.pledges.items') as $pledge)
                    <article class="v2-card">
                        <img src="{{ asset('images/'.$pledgeIcons[$loop->index % count($pledgeIcons)]) }}" alt="" loading="lazy" width="96" height="96">
                        <h3 class="v2-title">{{ $pledge['title'] }}</h3>
                        <p>{{ $pledge['body'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="pv2-section pv2-formal" aria-labelledby="pv2-formal">
            <h2 id="pv2-formal" class="pv2-title">{{ __('privacy.formal.heading') }}</h2>
            <p class="pv2-sub">{{ __('privacy.formal.intro') }}</p>

            <div class="v2-card">
                @foreach (__('privacy.formal.sections') as $section)
                    <article>
                        <h3 class="v2-title">{{ $section['title'] }}</h3>

                        @foreach ($section['paragraphs'] as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach

                        @if (! empty($section['items']))
                            <ul>
                                @foreach ($section['items'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        <section class="pv2-cta" aria-labelledby="pv2-contact">
            <h2 id="pv2-contact" class="pv2-title">{{ __('privacy.contact.heading') }}</h2>
            <p>{{ __('privacy.contact.body') }}</p>
            <x-v2.button href="mailto:{{ __('privacy.contact.email') }}">{{ __('privacy.contact.email') }}</x-v2.button>
        </section>
    </main>

    @include('landing.public.footer')
</div>
@endsection
