@extends('layouts.app')

@section('title', __('ui_v2.crm.customers_title'))

@section('content')
@php($status = $currentStatus ?? 'active')

{{-- A validation error comes back as HTML that would be swapped into the table: show its
     messages instead. The listener is on window so that it has the last word. --}}
<div class="salesv2"
    x-data="{ success: false, errors: [], rowErrors: [] }"
    x-on:htmx:before-swap.window="
        if ($event.detail.xhr.status === 422 && $el.contains($event.detail.target)) {
            const page = new DOMParser().parseFromString($event.detail.xhr.responseText, 'text/html');
            const messages = [...page.querySelectorAll('.form-error')].map((item) => item.textContent);
            $event.detail.shouldSwap = false;
            $event.detail.isError = true;
            $event.detail.requestConfig.elt.closest('#customers-table-container') ? rowErrors = messages : errors = messages;
        }
    "
    x-on:htmx:before-request="if ($event.target.closest('#customers-table-container')) { rowErrors = []; }">
    <x-v2.banner x-show="success" x-cloak>{{ __('crm.messages.customer_added') }}</x-v2.banner>
    <x-v2.banner type="error" x-show="errors.length > 0" x-cloak>
        <div>{{ __('ui_v2.crm.errors_heading') }}</div>
        <div x-text="errors.join(', ')"></div>
    </x-v2.banner>

    <x-v2.form-card :title="__('ui_v2.crm.add_customer')"
        :action="route('app.customers.store')"
        hx-post="{{ route('app.customers.store') }}"
        hx-target="#customers-body"
        hx-swap="afterbegin"
        x-on:htmx:before-request="errors = []; success = false"
        x-on:htmx:after-request="if ($event.detail.successful) { success = true; window.ChickenCare.htmx.resetForm($event); setTimeout(() => success = false, 3000); }">
        <x-v2.form-row :cols="2">
            <x-v2.input name="name" :label="__('ui_v2.crm.name')" required :placeholder="__('ui_v2.crm.name_placeholder')" />
            <x-v2.input name="phone" :label="__('ui_v2.crm.phone')" :placeholder="__('ui_v2.crm.phone_placeholder')" />
        </x-v2.form-row>
        <x-v2.textarea name="notes" :label="__('ui_v2.crm.notes')" :rows="2" :placeholder="__('ui_v2.crm.customer_notes_placeholder')" />
        <x-v2.submit class="crmv2-submit"
            :label="__('ui_v2.crm.add_customer')"
            :saving-label="__('ui.submit_button.saving')"
            :saved-label="__('ui.submit_button.saved')" />
    </x-v2.form-card>

    <x-v2.banner type="error" x-show="rowErrors.length > 0" x-cloak>
        <div>{{ __('ui_v2.crm.errors_heading') }}</div>
        <div x-text="rowErrors.join(', ')"></div>
    </x-v2.banner>

    <x-v2.card>
        <div class="salesv2-controls">
            <div class="salesv2-search" role="search">
                <input type="search" id="customer-search" name="search" class="v2-input"
                    placeholder="{{ __('ui_v2.crm.search_placeholder') }}"
                    aria-label="{{ __('ui_v2.crm.search_aria') }}"
                    value="{{ $search ?? '' }}"
                    hx-get="{{ route('app.customers.index') }}"
                    hx-trigger="input changed delay:300ms, search"
                    hx-target="#customers-table-container"
                    hx-swap="innerHTML"
                    hx-vals="js:{status: document.querySelector('.salesv2-filters [aria-current]').dataset.status}">
            </div>

            {{-- The choice and the search apply together --}}
            <nav class="v2-tabs salesv2-filters" aria-label="{{ __('ui_v2.crm.filter_status_aria') }}" x-data>
                @foreach (['active', 'inactive', 'all'] as $value)
                    <a href="{{ route('app.customers.index', ['status' => $value]) }}" class="v2-tab" data-status="{{ $value }}"
                        @if ($status === $value) aria-current="page" @endif
                        hx-get="{{ route('app.customers.index', ['status' => $value]) }}"
                        hx-include="#customer-search"
                        hx-target="#customers-table-container"
                        hx-swap="innerHTML"
                        hx-push-url="true"
                        x-on:htmx:before-request="$el.parentElement.querySelectorAll('.v2-tab').forEach((tab) => tab.removeAttribute('aria-current')); $el.setAttribute('aria-current', 'page')">{{ __('ui_v2.crm.status_'.$value) }}</a>
                @endforeach
            </nav>
        </div>

        <div id="customers-table-container" data-refresh>
            @include('customers.partials.table')
        </div>
    </x-v2.card>
</div>
@endsection
