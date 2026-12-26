@php($label = $mode === 'register' ? 'auth.social.sign_up_with' : 'auth.social.continue_with')

<div class="auth-social" aria-label="{{ __('auth.social.aria_label') }}">
    <div class="auth-social__buttons">
        @foreach (['google' => 'G', 'facebook' => 'f'] as $provider => $letter)
            <x-v2.button variant="quiet" size="small" class="auth-social__button auth-social__button--{{ $provider }}"
                :href="route('social.redirect', ['provider' => $provider])"
                :aria-label="__($label, ['provider' => __('auth.social.providers.'.$provider)])">
                <span class="auth-social__icon" aria-hidden="true">{{ $letter }}</span>
                <span aria-hidden="true">{{ __('auth.social.providers.'.$provider) }}</span>
            </x-v2.button>
        @endforeach
    </div>

    <div class="auth-social__separator" aria-hidden="true">
        <span>{{ $mode === 'register' ? __('auth.social.or_sign_up_with_email') : __('auth.social.or_continue_with_email') }}</span>
    </div>
</div>
