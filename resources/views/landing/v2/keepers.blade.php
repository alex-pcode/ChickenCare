<section class="lv2-keepers">
    <article class="lv2-keeper lv2-keeper--family">
        <h2>{{ __('landing.keepers.family.title') }}</h2>
        <p>{{ __('landing.keepers.family.text') }}</p>
        <ul class="lv2-eggs">
            @foreach (__('landing.keepers.family.points') as $point)
                <li>{{ $point }}</li>
            @endforeach
        </ul>
        <img src="{{ asset('images/v2/family.webp') }}" alt="" width="708" height="760" loading="lazy">
    </article>
    <article class="lv2-keeper lv2-keeper--business">
        <h2>{{ __('landing.keepers.business.title') }}</h2>
        <p>{{ __('landing.keepers.business.text') }}</p>
        <ul class="lv2-eggs">
            @foreach (__('landing.keepers.business.points') as $point)
                <li>{{ $point }}</li>
            @endforeach
        </ul>
        <img src="{{ asset('images/v2/business.webp') }}" alt="" width="576" height="760" loading="lazy">
    </article>
</section>
