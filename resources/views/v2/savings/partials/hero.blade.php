{{-- The top half of the panel; the period's figures under it are swapped on their own --}}
@php
    use Illuminate\Support\HtmlString;

    $words = $user->isBusiness() ? 'savings.business_hero' : 'savings.hero';
    $title = new HtmlString(
        '<span class="d-none-mobile">'.e(__($words.'.title')).'</span>'
        .'<span class="d-only-mobile">'.e(__($words.'.title_short')).'</span>'
    );
@endphp

<x-v2.panel class="sv2-panel" :title="$title" image="images/cute-chicken-pecking-a-calculator.webp" heading-id="savings-hero-title">
    {{ __($words.'.detail_short') }}
    <span class="d-none-mobile sv2-detail">{{ __($words.'.detail') }}</span>

    {{-- A business earns what it sells for, so its own price is in the settings --}}
    @unless ($user->isBusiness())
        <x-slot:action class="sv2-action">
            {{-- The reply isn't swapped in: it is always this month's, whatever period is shown --}}
            <form id="savings-price-form" class="sv2-price"
                method="POST"
                action="{{ route('app.savings.preferences.update') }}"
                hx-patch="{{ route('app.savings.preferences.update') }}"
                hx-target="#savings-financial-summary"
                hx-swap="none">
                @csrf
                @method('PATCH')

                <x-v2.input type="number" name="egg_price" :label="__('ui_v2.savings.egg_price')" :value="$user->egg_price"
                    step="0.01" min="0" max="999.99" inputmode="decimal" x-on:focus="$el.select()" x-on:click="$el.select()" />
                <x-v2.submit :label="__('ui_v2.savings.apply')" />
            </form>

            <p class="v2-field__error" role="alert" x-show="priceErrors.length > 0" x-cloak x-text="priceErrors.join(' ')"></p>
        </x-slot:action>
    @endunless
</x-v2.panel>
