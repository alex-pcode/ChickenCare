@php
    $title = new \Illuminate\Support\HtmlString('<span id="av2-hero-title" data-refresh>'.e($user->name).'</span>');
    $yearGoal = (int) $user->yearly_egg_goal;
@endphp

{{-- Only the text and figures refresh, so the illustration doesn't replay its entrance --}}
<x-v2.panel :title="$title" image="images/cute chicken fixing icon.webp">
    {{ $user->email }}
    <x-slot:facts id="av2-hero-figures" data-refresh>
        <x-v2.panel.fact :label="__('account.billing.current_plan')" :value="__('account.billing.tiers.'.($user->isPremium() ? 'premium' : 'free'))" />
        <x-v2.panel.fact :label="__('ui_v2.account.goal')" :value="__('ui_v2.account.goals.'.($user->chicken_goal?->value ?? 'hobby'))" />
        <x-v2.panel.fact :label="__('ui_v2.account.yearly_egg_goal')" :value="$yearGoal > 0 ? number_format($yearGoal) : '—'" />
        <x-v2.panel.fact :label="__('ui_v2.account.egg_price')" :value="\App\Support\Money::usd((float) ($user->egg_price ?? 0.30))" />
    </x-slot:facts>
</x-v2.panel>
