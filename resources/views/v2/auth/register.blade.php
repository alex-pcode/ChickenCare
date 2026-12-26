@extends('layouts.guest')

@section('title', __('auth.pages.register.title'))

@section('content')
<div class="auth-box">
    <x-v2.panel title-as="h1" :title="__('auth.pages.register.title')" image="images/cute chicken register icon.webp" motion="none" />

    <x-v2.card as="div">
        @if (session('auth_error'))
            <x-v2.banner type="error">{{ session('auth_error') }}</x-v2.banner>
        @endif

        @include('auth.partials.social-providers', ['mode' => 'register'])

        <form method="POST" action="{{ route('register') }}" class="v2-form">
            @csrf

            <x-v2.input name="name" :label="__('auth.fields.name')" required autofocus autocomplete="name" />
            <x-v2.input type="email" name="email" :label="__('auth.fields.email')" required autocomplete="username" />
            <x-v2.input type="password" name="password" :label="__('auth.fields.password')" required autocomplete="new-password" />
            <x-v2.input type="password" name="password_confirmation" :label="__('auth.fields.password_confirmation')" required autocomplete="new-password" />

            <x-v2.button type="submit" class="auth-submit">{{ __('auth.pages.register.submit') }}</x-v2.button>

            <x-v2.link class="auth-link" :href="route('login')">{{ __('auth.pages.register.already_registered') }}</x-v2.link>
        </form>
    </x-v2.card>
</div>
@endsection
