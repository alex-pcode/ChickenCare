@extends('layouts.app')

@section('title', __('savings.page.title'))

@section('content')
{{--
    A rejected request (422) is listed beside what was being changed instead of being swapped
    in. On window, so it runs after the app's handler that would swap it.
--}}
<div class="sv2"
    x-data="{ priceErrors: [], periodErrors: [] }"
    x-on:htmx:before-request="priceErrors = []; periodErrors = []"
    x-on:htmx:before-swap.window="
        const { xhr, requestConfig } = $event.detail;
        if (xhr.status === 422 && $root.contains(requestConfig?.elt)) {
            const list = [...new DOMParser().parseFromString(xhr.responseText, 'text/html').querySelectorAll('.form-error')].map((item) => item.textContent);
            if (requestConfig.elt.closest('#savings-price-form')) { priceErrors = list; } else { periodErrors = list; }
            $event.detail.shouldSwap = false;
            $event.detail.isError = true;
        }
    ">
    <div class="sv2-top">
        @include('savings.partials.hero')

        <div class="sv2-money">
            <x-v2.banner type="error" x-show="periodErrors.length > 0" x-cloak>
                <div x-text="periodErrors.join(' ')"></div>
            </x-v2.banner>

            {{-- Fetched again after the egg price is saved (resources/js/v2-refresh.js) --}}
            <div id="savings-financial-summary" class="sv2-summary-region" data-refresh>
                @include('savings.partials.financial-summary')
            </div>
        </div>
    </div>

    @include('savings.partials.lifetime-impact')
</div>
@endsection
