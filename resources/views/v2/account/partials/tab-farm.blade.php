@php
    $goal = $user->chicken_goal?->value ?? 'hobby';
    $yearGoal = $user->yearly_egg_goal ?? 0;
@endphp

<div class="av2-grid" x-data="{ goal: '{{ $goal }}' }">
    <div @class(['av2-wide' => ! $hasEggEntries])>
        <x-v2.form-card
            :title="__('account.preferences.title')"
            :subtitle="__('account.preferences.subtitle')"
            method="PATCH"
            action="{{ route('app.account.update-preferences') }}"
            hx-patch="{{ route('app.account.update-preferences') }}"
            hx-target="#account-tab-content"
            hx-swap="innerHTML">
            <x-v2.field name="chicken_goal" :label="__('account.preferences.chicken_goal')">
                <select id="chicken_goal" name="chicken_goal" class="v2-input v2-input--select" x-model="goal" required>
                    @foreach (['hobby', 'business'] as $option)
                        <option value="{{ $option }}" @selected($goal === $option)>{{ __('account.goal_options.'.$option) }}</option>
                    @endforeach
                </select>
                <p class="v2-field__hint" x-show="goal === 'hobby'" x-cloak>{{ __('account.preferences.chicken_goal_help_hobby') }}</p>
                <p class="v2-field__hint" x-show="goal === 'business'" x-cloak>{{ __('account.preferences.chicken_goal_help_business') }}</p>
            </x-v2.field>

            <x-v2.form-row>
                <x-v2.input type="number" name="yearly_egg_goal" :label="__('account.preferences.yearly_egg_goal')" :value="$yearGoal"
                    :placeholder="__('account.preferences.yearly_egg_goal_placeholder')" min="0" max="1000000" required />
                <x-v2.input type="number" name="egg_price" :label="__('account.preferences.egg_price')" :value="$user->egg_price ?? '0.30'"
                    placeholder="0.30" step="0.01" min="0" max="999.99" required />
            </x-v2.form-row>

            {{-- This year's progress towards the goal above --}}
            @if ($yearGoal > 0)
                @php
                    $percentage = round(($yearProgress / $yearGoal) * 100, 1);
                    $overGoal = $yearProgress > $yearGoal;
                    $progress = __('account.progress.'.($overGoal ? 'over_goal' : 'summary'), ['count' => number_format($yearProgress), 'percentage' => $percentage, 'goal' => number_format($yearGoal)]);
                @endphp
                <div @class(['av2-progress', 'av2-progress--over' => $overGoal])>
                    <p>{{ $progress }}</p>
                    <div class="v2-meter" role="progressbar" aria-label="{{ $progress }}" aria-valuenow="{{ $yearProgress }}" aria-valuemin="0" aria-valuemax="{{ $yearGoal }}">
                        <span style="width: {{ min(100, $percentage) }}%"></span>
                    </div>
                </div>
            @endif

            <x-v2.submit
                :label="__('account.preferences.save')"
                :saving-label="__('ui.submit_button.saving')"
                :saved-label="__('ui.submit_button.saved')" />
        </x-v2.form-card>
    </div>

    @if ($hasEggEntries)
        <x-v2.card class="av2-historical" :title="__('account.historical.title')" :subtitle="__('account.historical.subtitle')">
            <p><strong>{{ __('account.historical.info_title') }}</strong></p>
            <p class="v2-muted">{{ __('account.historical.info_body') }}</p>
            <x-v2.button variant="quiet" size="small"
                hx-get="{{ route('app.eggs.backfill-form') }}"
                hx-target="#modal-container">{{ __('account.historical.action') }}</x-v2.button>
        </x-v2.card>
    @endif
</div>

@includeWhen(($saved ?? false) && $user->isPremium(), 'account.partials.savings-name')
