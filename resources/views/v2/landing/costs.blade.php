@extends('layouts.guest')

@section('title', __('ui_v2.public.costs.title'))
@section('description', __('ui_v2.public.costs.description'))

@section('full-content')
<div class="ui-v2 v2-guest pv2">
    @include('landing.public.nav')

    <main>
        <header class="pv2-intro">
            <h1>{{ __('ui_v2.public.costs.headline') }}</h1>
            <p>{{ __('ui_v2.public.costs.sub') }}</p>
        </header>

        <section class="pv2-calculator" id="calculator">
            @include('viability.partials.calculator', ['newDefaults' => $newDefaults, 'after' => 'landing.public.bridge'])
        </section>

        @include('landing.public.pricing')
        @include('landing.public.cta')
    </main>

    @include('landing.public.footer')
</div>
@endsection
