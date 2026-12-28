<section id="pricing" class="lv2-pricing">
    <div class="lv2-wrap">
        <h2 class="lv2-title">{{ __('landing.pricing.title') }}</h2>
        <p class="lv2-lead">{{ __('landing.pricing.lead') }}</p>

        <div class="lv2-plans">
            <article class="lv2-plan">
                <div class="lv2-egg lv2-egg--pale lv2-plan__egg"><p class="lv2-stamp"><strong>$0</strong></p></div>
                <h3>{{ __('landing.pricing.free.name') }}</h3>
                <ul class="lv2-eggs">
                    @foreach (__('landing.pricing.free.points') as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('register') }}" class="lv2-btn lv2-btn--ghost">{{ __('landing.start') }}</a>
                <p class="lv2-plan__note">{{ __('landing.no_card') }}</p>
            </article>

            <article class="lv2-plan">
                <div class="lv2-egg lv2-plan__egg"><p class="lv2-stamp"><strong>$5</strong><span class="lv2-stamp__label">{{ __('landing.pricing.monthly.unit') }}</span></p></div>
                <h3>{{ __('landing.pricing.monthly.name') }}</h3>
                <ul class="lv2-eggs">
                    @foreach (__('landing.pricing.monthly.points') as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('register') }}" class="lv2-btn lv2-btn--ghost">{{ __('landing.pricing.monthly.action') }}</a>
                <p class="lv2-plan__note">{{ __('landing.pricing.monthly.note') }}</p>
            </article>

            <article class="lv2-plan lv2-plan--lifetime">
                <div class="lv2-egg lv2-egg--gold lv2-plan__egg"><p class="lv2-stamp"><strong>$60</strong><span class="lv2-stamp__label">{{ __('landing.pricing.lifetime.unit') }}</span></p></div>
                <h3>{{ __('landing.pricing.lifetime.name') }}</h3>
                <ul class="lv2-eggs">
                    @foreach (__('landing.pricing.lifetime.points') as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('register') }}" class="lv2-btn">{{ __('landing.pricing.lifetime.action') }}</a>
                <p class="lv2-plan__note">{{ __('landing.pricing.lifetime.note') }}</p>
            </article>
        </div>
    </div>
</section>
