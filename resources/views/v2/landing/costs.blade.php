@extends('layouts.guest')

@section('title', __('ui_v2.public.costs.title'))

@section('full-content')
<div class="ui-v2 v2-guest pv2">
    @include('landing.public.nav')

    <main>
        <section class="v2-panel pv2-hero" aria-labelledby="pv2-title">
            <h1 id="pv2-title">{{ __('ui_v2.public.costs.headline') }} {{ __('ui_v2.public.costs.headline_accent') }}</h1>
            <p>{{ __('ui_v2.public.costs.sub') }}</p>
            <x-v2.button :href="route('register')">{{ __('ui_v2.public.costs.action') }}</x-v2.button>
        </section>

        <section class="pv2-calculator" id="calculator">
            @include('viability.partials.calculator', ['newDefaults' => $newDefaults])
        </section>

        @include('landing.public.pricing')
        @include('landing.public.cta')
    </main>

    @include('landing.public.footer')
</div>
@endsection
