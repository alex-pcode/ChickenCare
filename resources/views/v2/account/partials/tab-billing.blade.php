@php($premium = $user->isPremium())

<div class="av2-grid">
    <x-v2.panel class="av2-wide" heading-id="av2-plan" :title="$premium ? __('account.billing.tiers.premium') : __('account.billing.tiers.free')">
        <span class="av2-plan__label">{{ __('account.billing.current_plan') }}</span>
        <span class="av2-plan__text">{{ $premium ? __('account.billing.descriptions.premium') : __('account.billing.descriptions.free') }}</span>
    </x-v2.panel>

    <x-v2.card class="av2-wide" :title="$premium ? __('account.billing.premium_access_title') : __('account.billing.free_access_title')">
        @if ($premium)
            <p>{{ __('account.billing.access_confirm') }}</p>
            <p class="v2-muted">{{ __('account.billing.support_hint') }}</p>
        @else
            <ul class="av2-features">
                @foreach (__('account.billing.features') as $feature)
                    <li>{{ $feature }}</li>
                @endforeach
            </ul>
            <x-v2.button variant="quiet" disabled :title="__('account.billing.upgrade_title')">{{ __('account.billing.upgrade') }}</x-v2.button>
        @endif
    </x-v2.card>
</div>
