<footer class="lv2-footer">
    <div class="lv2-footer__inner">
        <p>&copy; {{ date('Y') }} ChickenCare</p>
        <nav aria-label="{{ __('landing.nav.footer') }}">
            <a href="#features">{{ __('landing.nav.features') }}</a>
            <a href="#pricing">{{ __('landing.nav.pricing') }}</a>
            <a href="{{ route('costs') }}">{{ __('landing.nav.costs') }}</a>
            <a href="{{ route('privacy') }}">{{ __('landing.nav.privacy') }}</a>
            @include('landing.v2.language')
        </nav>
    </div>
</footer>
