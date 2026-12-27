@extends('layouts.app')

@section('title', __('savings.page.title'))

@section('content')
{{--
    A rejected request (422) is listed beside what was being changed instead of being swapped
    in. On window, so it runs after the app's handler that would swap it.
--}}
<div class="sv2"
    x-data="{ priceErrors: [], periodErrors: [] }"
    x-on:htmx:before:request="priceErrors = []; periodErrors = []"
    x-on:htmx:before:swap.window="
        const list = window.ChickenCare.htmx.holdRejected($event, ({ element }) => $root.contains(element));
        if (list) {
            if (window.ChickenCare.htmx.requestOf($event).element.closest('#savings-price-form')) { priceErrors = list; } else { periodErrors = list; }
        }
    ">
    <x-v2.banner type="error" x-show="periodErrors.length > 0" x-cloak>
        <div x-text="periodErrors.join(' ')"></div>
    </x-v2.banner>

    <div class="sv2-top">
        @include('savings.partials.hero')

        {{-- Fetched again after the egg price is saved (resources/js/v2-refresh.js) --}}
        <div id="savings-financial-summary" data-refresh>
            @include('savings.partials.financial-summary')
        </div>
    </div>

    @include('savings.partials.lifetime-impact')
</div>
@endsection
