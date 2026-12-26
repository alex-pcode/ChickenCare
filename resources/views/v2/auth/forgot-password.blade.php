@extends('layouts.guest')

@section('title', __('auth.pages.forgot_password.title'))

@section('content')
<div class="auth-box">
    <x-v2.panel title-as="h1" :title="__('auth.pages.forgot_password.title')" />

    <x-v2.card as="div">
        <p class="v2-muted auth-text">{{ __('auth.pages.forgot_password.description') }}</p>

        @if (session('status'))
            <x-v2.banner>{{ session('status') }}</x-v2.banner>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="v2-form">
            @csrf

            <x-v2.input type="email" name="email" :label="__('auth.fields.email')" required autofocus />

            <x-v2.button type="submit" class="auth-submit">{{ __('auth.pages.forgot_password.submit') }}</x-v2.button>
        </form>
    </x-v2.card>
</div>
@endsection
