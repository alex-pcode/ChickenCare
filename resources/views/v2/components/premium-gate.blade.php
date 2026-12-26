@props(['feature' => null])

<div class="v2-premium premium-gate">
    <h3 class="v2-title">{{ __('premium.title') }}</h3>
    <p class="v2-muted">
        {{ $feature ? __('premium.description_with_feature', ['feature' => $feature]) : __('premium.description_default') }}
    </p>
</div>
