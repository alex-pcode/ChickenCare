@extends('layouts.guest')

@section('title', 'Know what your chickens really cost')

@section('full-content')
<div class="lv2" x-data="landingV2(@js([...$estimateDefaults, 'startingCost' => 200]), @js($estimateOptions))">
    @include('landing.v2.nav')

    <main>
        @include('landing.v2.hero')
        @include('landing.v2.problems')
        @include('landing.v2.carton')
        @include('landing.v2.features')
        @include('landing.v2.keepers')
        @include('landing.v2.reviews')
        @include('landing.v2.calculator')
        @include('landing.v2.pricing')
        @include('landing.v2.closing')
    </main>

    @include('landing.v2.footer')
    @include('landing.partials.fullscreen-modal')
</div>
@endsection
