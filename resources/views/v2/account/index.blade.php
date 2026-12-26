@php
    $skel = $skel ?? false;
@endphp

@extends('layouts.app')

@section('title', __('account.page.title'))

@section('content')
{{-- The tab forms answer a failed htmx save with JSON: keep it out of the page and list it here.
     The swap rule listens on window so that it runs after the app's own, on document. --}}
<div class="av2"
    x-data="{
        banner: null,
        errors: [],
        timer: null,
        show(type, message) {
            this.errors = [];
            this.banner = { type, message };
            clearTimeout(this.timer);
            if (type === 'success') { this.timer = setTimeout(() => this.banner = null, 3000); }
        },
    }"
    x-on:account-profile-updated.window="show('success', @js(__('account.messages.profile_updated')))"
    x-on:account-preferences-updated.window="show('success', @js(__('account.messages.preferences_updated')))"
    x-on:account-password-reset-sent.window="show('success', @js(__('account.messages.password_reset_sent')))"
    x-on:account-password-reset-failed.window="show('error', $event.detail?.message || @js(__('account.messages.password_reset_failed')))"
    x-on:htmx:before-swap.window="if ($event.detail.xhr.status === 422 && $event.detail.target?.id === 'account-tab-content') { $event.detail.shouldSwap = false; $event.detail.isError = true; }"
    x-on:htmx:before-request="errors = []; banner = null"
    x-on:htmx:response-error="if ($event.detail.xhr.status === 422) { errors = window.ChickenCare.htmx.extractErrors($event.detail.xhr); }">
    <x-v2.tabs :label="__('account.page.tabs_aria_label')">
        @foreach (['profile', 'farm', 'billing'] as $id)
            <x-v2.tabs.tab :active="$tab === $id"
                hx-get="{{ route('app.account.index', ['tab' => $id]) }}"
                hx-target="#account-tab-content"
                hx-push-url="true"
                hx-swap="innerHTML">{{ __('account.tabs.'.$id) }}</x-v2.tabs.tab>
        @endforeach
    </x-v2.tabs>

    @include('account.partials.hero')

    <div id="account-banner">
        <template x-if="banner">
            <div class="v2-banner av2-message" x-bind:class="'v2-banner--' + banner.type"
                x-bind:role="banner.type === 'error' ? 'alert' : 'status'">
                <span x-text="banner.message"></span>
                <button type="button" class="av2-message__close" x-on:click="banner = null" aria-label="{{ __('account.page.dismiss_banner') }}">&times;</button>
            </div>
        </template>
        <x-v2.banner type="error" x-show="errors.length > 0" x-cloak>
            <div>{{ __('ui_v2.account.errors_heading') }}</div>
            <div x-text="errors.join(' ')"></div>
        </x-v2.banner>
    </div>

    <div id="account-tab-content" class="has-loading-skeleton" data-loading-skeleton="account-tab">
        @if ($skel)
            <div class="av2-grid" aria-hidden="true">
                @for ($i = 0; $i < 2; $i++)
                    <x-v2.card>
                        <div class="v2-form">
                            <x-ui.skel block="title" />
                            <x-ui.skel block="body-wide" />
                            <x-ui.skel block="body-wide" />
                            <x-ui.skel block="body-wide" />
                        </div>
                    </x-v2.card>
                @endfor
            </div>
        @else
            @include("account.partials.tab-{$tab}")
        @endif
    </div>
</div>
@endsection
