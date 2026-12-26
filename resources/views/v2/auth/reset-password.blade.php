@extends('layouts.guest')

@section('title', __('auth.pages.reset_password.title'))

@section('content')
<div class="auth-box">
    <x-v2.panel title-as="h1" :title="__('auth.pages.reset_password.title')" />

    <x-v2.card as="div">
        <form method="POST" action="{{ route('password.store') }}" class="v2-form">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <x-v2.input type="email" name="email" :label="__('auth.fields.email')" :value="$request->email" required autofocus autocomplete="username" />
            <x-v2.input type="password" name="password" :label="__('auth.fields.password')" required autocomplete="new-password" />
            <x-v2.input type="password" name="password_confirmation" :label="__('auth.fields.password_confirmation')" required autocomplete="new-password" />

            <x-v2.button type="submit" class="auth-submit">{{ __('auth.pages.reset_password.submit') }}</x-v2.button>
        </form>
    </x-v2.card>
</div>
@endsection
