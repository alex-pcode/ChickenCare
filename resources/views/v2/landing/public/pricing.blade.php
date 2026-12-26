<section id="pricing" class="pv2-section" aria-labelledby="pv2-pricing-title">
    <h2 id="pv2-pricing-title" class="pv2-title">{{ __('ui_v2.public.pricing.title') }}</h2>
    <p class="pv2-sub">{{ __('ui_v2.public.pricing.sub') }}</p>

    <div class="pv2-plans">
        @foreach (__('ui_v2.public.pricing.plans') as $id => $plan)
            <article class="v2-card pv2-plan pv2-plan--{{ $id }}">
                @if (isset($plan['popular']))
                    <x-v2.badge tone="warn" class="pv2-plan__popular">{{ $plan['popular'] }}</x-v2.badge>
                @endif
                <p class="pv2-plan__price">{{ $plan['price'] }}@if (isset($plan['unit']))<span>{{ $plan['unit'] }}</span>@endif</p>
                <h3 class="v2-title">{{ $plan['name'] }}</h3>
                <ul>
                    @foreach ($plan['features'] as $feature)
                        <li>{{ $feature }}</li>
                    @endforeach
                </ul>
                <x-v2.button :variant="$id === 'lifetime' ? 'violet' : 'quiet'" size="small" :href="route('register')">{{ $plan['action'] }}</x-v2.button>
                <p class="v2-muted">{{ $plan['note'] }}</p>
            </article>
        @endforeach
    </div>

    <p class="pv2-sub">{{ __('ui_v2.public.pricing.footer') }}</p>
</section>
