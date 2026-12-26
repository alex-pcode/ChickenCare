@extends('layouts.guest')

@section('title', __('auth.pages.confirm_password.title'))

@section('content')
<div class="auth-box">
    <x-v2.panel title-as="h1" :title="__('auth.pages.confirm_password.title')" />

    <x-v2.card as="div">
        <p class="v2-muted auth-text">{{ __('auth.pages.confirm_password.description') }}</p>

        <form method="POST" action="{{ route('password.confirm') }}" class="v2-form">
            @csrf

            <x-v2.input type="password" name="password" :label="__('auth.fields.password')" required autocomplete="current-password" />

            <x-v2.button type="submit" class="auth-submit">{{ __('auth.pages.confirm_password.submit') }}</x-v2.button>
        </form>
    </x-v2.card>
</div>
@endsection
