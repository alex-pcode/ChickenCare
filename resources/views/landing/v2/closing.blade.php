<section class="lv2-closing">
    <div class="lv2-wrap">
        <h2>{{ __('landing.closing.title') }}</h2>
        <p><span x-show="touched" x-cloak>{{ __('landing.closing.guess') }} <strong x-text="price"></strong> {{ __('landing.closing.guess_end') }}</span> {{ __('landing.closing.text') }}</p>
        @auth
            <a href="{{ route('app.dashboard') }}" class="lv2-btn">{{ __('landing.to_dashboard') }}</a>
        @else
            <a href="{{ route('register') }}" class="lv2-btn">{{ __('landing.closing.action') }}</a>
        @endauth
    </div>
    <div class="lv2-closing__flock" aria-hidden="true">
        @foreach (['happy', 'shrug', 'happy', 'notes', 'happy', 'wallet', 'happy'] as $pose)
            <img src="{{ asset("images/v2/hen-{$pose}-sm.webp") }}" alt="" height="240" loading="lazy">
        @endforeach
    </div>
</section>
