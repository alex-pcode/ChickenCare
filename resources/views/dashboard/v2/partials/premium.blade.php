<section class="dv2-panel dv2-premium" aria-labelledby="dv2-premium-title">
    <img src="{{ asset('images/v2/hen-wallet-sm.webp') }}" alt="" height="240" loading="lazy">
    <div>
        <h2 class="dv2-title" id="dv2-premium-title">{{ __('dashboard_v2.premium.heading') }}</h2>
        <p>{{ __('dashboard_v2.premium.text') }}</p>
    </div>
    <a class="dv2-btn dv2-btn--violet" href="{{ route('app.account.index', ['tab' => 'billing']) }}">{{ __('dashboard_v2.premium.link') }}</a>
</section>
