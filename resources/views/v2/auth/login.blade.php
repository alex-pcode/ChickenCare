@extends('layouts.guest')

@section('title', __('auth.pages.login.title'))

@section('content')
<div class="auth-box">
    <x-v2.panel title-as="h1" :title="__('auth.pages.login.title')" image="images/cute chicken sign in icon.webp" motion="none" />

    <x-v2.card as="div">
        @if (session('auth_error'))
            <x-v2.banner type="error">{{ session('auth_error') }}</x-v2.banner>
        @endif

        @if (session('status'))
            <x-v2.banner>{{ session('status') }}</x-v2.banner>
        @endif

        @include('auth.partials.social-providers', ['mode' => 'login'])

        <form method="POST" action="{{ route('login') }}" class="v2-form">
            @csrf

            <x-v2.input type="email" name="email" :label="__('auth.fields.email')" required autofocus autocomplete="username" />
            <x-v2.input type="password" name="password" :label="__('auth.fields.password')" required autocomplete="current-password" />

            <label for="remember_me" class="auth-check">
                <input id="remember_me" type="checkbox" name="remember">
                {{ __('auth.pages.login.remember') }}
            </label>

            <x-v2.button type="submit" class="auth-submit">{{ __('auth.pages.login.submit') }}</x-v2.button>

            @if (Route::has('password.request'))
                <x-v2.link class="auth-link" :href="route('password.request')">{{ __('auth.pages.login.forgot_password') }}</x-v2.link>
            @endif
        </form>
    </x-v2.card>
</div>
@endsection
