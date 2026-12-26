@php($premium = $user->isPremium())

<div class="av2-grid">
    {{-- The plan itself is in the panel above the tabs' content --}}
    <x-v2.card class="av2-wide" :subtitle="$premium ? __('account.billing.descriptions.premium') : __('account.billing.descriptions.free')" :title="$premium ? __('account.billing.premium_access_title') : __('account.billing.free_access_title')">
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
