<section class="lv2-closing">
    <div class="lv2-wrap">
        <h2>Stop guessing.</h2>
        <p><span x-show="touched" x-cloak>Your guess is <strong x-text="price"></strong> an egg.</span> Log a few eggs and a few feed bags, and in a month you'll know. Not so they have to earn their keep. Every chicken in your yard is one already saved from a cage.</p>
        @auth
            <a href="{{ route('app.dashboard') }}" class="lv2-btn">Go to my dashboard</a>
        @else
            <a href="{{ route('register') }}" class="lv2-btn">Find my real number, free</a>
        @endauth
    </div>
    <div class="lv2-closing__flock" aria-hidden="true">
        @foreach (['happy', 'shrug', 'happy', 'notes', 'happy', 'wallet', 'happy'] as $pose)
            <img src="{{ asset("images/v2/hen-{$pose}-sm.webp") }}" alt="" height="240" loading="lazy">
        @endforeach
    </div>
</section>
