@extends('layouts.guest')

@section('title', __('auth.pages.verify_email.title'))

@section('content')
<div class="auth-box">
    <x-v2.panel title-as="h1" :title="__('auth.pages.verify_email.title')" />

    <x-v2.card as="div">
        <p class="v2-muted auth-text">{{ __('auth.pages.verify_email.description') }}</p>

        @if (session('status') == 'verification-link-sent')
            <x-v2.banner>{{ __('auth.pages.verify_email.status') }}</x-v2.banner>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="v2-form">
            @csrf
            <x-v2.button type="submit" class="auth-submit">{{ __('auth.pages.verify_email.resend') }}</x-v2.button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="v2-form">
            @csrf
            <x-v2.link type="submit" class="auth-link">{{ __('auth.pages.verify_email.logout') }}</x-v2.link>
        </form>
    </x-v2.card>
</div>
@endsection
