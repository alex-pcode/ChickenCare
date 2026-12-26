@php
    $selectedLocale = old('locale', $user->locale ?? app()->getLocale());
    $locales = collect(config('app.supported_locales', ['en']))->mapWithKeys(fn ($locale) => [$locale => __('account.locales.'.$locale)])->all();
@endphp

<div class="av2-grid">
    <x-v2.form-card
        :title="__('account.profile.title')"
        :subtitle="__('account.profile.subtitle')"
        method="PATCH"
        action="{{ route('app.account.update-profile') }}"
        hx-patch="{{ route('app.account.update-profile') }}"
        hx-target="#account-tab-content"
        hx-swap="innerHTML">
        <x-v2.input name="name" :label="__('account.profile.display_name')" :value="$user->name"
            :placeholder="__('account.profile.display_name_placeholder')" required />

        <div class="v2-field">
            <div class="av2-email">
                <label class="v2-field__label" for="email">{{ __('account.profile.email_address') }}</label>
                <x-v2.badge tone="up">{{ __('account.profile.verified') }}</x-v2.badge>
            </div>
            <input type="email" id="email" name="email" value="{{ $user->email }}" class="v2-input" aria-describedby="email-hint" disabled readonly>
            <p class="v2-field__hint" id="email-hint">{{ __('account.profile.email_readonly') }}</p>
        </div>

        <x-v2.select name="locale" :label="__('account.profile.language')" :options="$locales" :value="$selectedLocale"
            :hint="__('account.profile.language_help')" placeholder="" required />

        <x-v2.submit
            :label="__('account.profile.save')"
            :saving-label="__('ui.submit_button.saving')"
            :saved-label="__('ui.submit_button.saved')" />
    </x-v2.form-card>

    <div class="av2-stack">
        <x-v2.card :title="__('account.appearance.title')" :subtitle="__('account.appearance.subtitle')">
            <x-ui.theme-toggle />
        </x-v2.card>

        <x-v2.card class="av2-security" :title="__('account.security.title')" :subtitle="__('account.security.subtitle')">
            <p>{{ __('account.security.hint', ['email' => $user->email]) }}</p>
            <x-v2.button variant="quiet" size="small" x-data x-on:click="$dispatch('open-password-reset-dialog')">
                {{ __('account.security.reset') }}
            </x-v2.button>

            {{-- The dialog is teleported after htmx has looked at a swapped tab, so hand it over again --}}
            <x-ui.confirm-dialog
                id="password-reset-dialog"
                :title="__('account.security.title')"
                :message="__('account.security.dialog_message', ['email' => $user->email])"
                :confirm-text="__('account.security.continue')"
                :cancel-text="__('account.security.cancel')"
                x-init="$nextTick(() => window.htmx.process($el))"
                hx-post="{{ route('app.account.password-reset-link') }}"
                hx-swap="none">
                @csrf
            </x-ui.confirm-dialog>
        </x-v2.card>
    </div>

    <x-v2.card class="av2-wide" :title="__('account.offline_queue.title')" :subtitle="__('account.offline_queue.subtitle')"
        x-data="window.ChickenCare.offlineQueue.failedItemsPanel()">
        <template x-if="loading">
            <p class="v2-muted">{{ __('account.offline_queue.loading') }}</p>
        </template>

        <template x-if="!loading && items.length === 0">
            <p class="v2-muted">{{ __('account.offline_queue.empty') }}</p>
        </template>

        <template x-if="!loading && items.length > 0">
            <ul class="av2-queue">
                <template x-for="item in items" :key="item.id">
                    <li>
                        <div>
                            <h3 x-text="item.sourceLabel"></h3>
                            <p class="v2-muted" x-text="formatTimestamp(item.failedAt || item.createdAt)"></p>
                            <p class="av2-queue__error" x-text="item.lastError"></p>
                        </div>
                        <x-v2.button variant="quiet" size="small" x-on:click="discard(item.id)">{{ __('account.offline_queue.discard') }}</x-v2.button>
                    </li>
                </template>
            </ul>
        </template>
    </x-v2.card>
</div>
