<footer class="pv2-footer">
    <a href="{{ route('landing') }}" class="pv2-brand">
        <img src="{{ asset('images/cute-chicken-icon.webp') }}" alt="" width="32" height="39">
        <span>ChickenCare</span>
    </a>

    <nav aria-label="{{ __('ui_v2.public.footer') }}">
        <a href="{{ route('landing') }}#features">{{ __('ui_v2.public.nav.features') }}</a>
        <a href="{{ route('landing') }}#pricing">{{ __('ui_v2.public.nav.pricing') }}</a>
        <a href="{{ route('costs') }}">{{ __('ui_v2.public.nav.costs') }}</a>
        <a href="{{ route('privacy') }}">{{ __('ui_v2.public.nav.privacy') }}</a>
        @include('landing.v2.language')
    </nav>

    <p>&copy; {{ date('Y') }} ChickenCare</p>
</footer>
