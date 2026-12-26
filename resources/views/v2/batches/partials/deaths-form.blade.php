@php
    $t = fn (string $key, array $replace = []) => __('ui_v2.batches.'.$key, $replace);
    $today = now()->format('Y-m-d');
    $causes = collect(\App\Enums\DeathCause::cases())->mapWithKeys(fn ($case) => [$case->value => $t('causes.'.$case->value)])->all();
@endphp

<div id="deaths-form-region" class="bv2-stack">
    @isset($successMessage)
        <x-v2.banner><div>{{ $successMessage }}</div></x-v2.banner>
    @endisset

    <x-v2.form-card :title="$t('log_loss_title')" :action="route('app.batches.deaths.store', $batch)"
        hx-post="{{ route('app.batches.deaths.store', $batch) }}"
        hx-target="#deaths-form-region"
        hx-swap="outerHTML">
        <x-v2.form-row :cols="4">
            <x-v2.date name="date" :label="$t('date')" :value="$today" :max="$today" required />
            <x-v2.input name="count" type="number" min="1" :max="$batch->current_count" :label="$t('number_lost')" :placeholder="$t('max', ['count' => $batch->current_count])" required />
            <x-v2.select name="cause" :label="$t('cause')" :options="$causes" value="unknown" placeholder="" required />
        </x-v2.form-row>
        <x-v2.input name="description" maxlength="500" :label="$t('description')" :placeholder="$t('loss_description_placeholder')" required />
        <x-v2.textarea name="notes" maxlength="2000" rows="3" :label="$t('additional_notes')" :placeholder="$t('loss_notes_placeholder')" />
        @if ($batch->current_count === 0)
            <x-v2.button variant="violet" type="submit" class="bv2-submit" disabled>{{ $t('log_loss') }}</x-v2.button>
        @else
            <x-v2.submit variant="violet" class="bv2-submit" :label="$t('log_loss')" :saving-label="$t('logging')" />
        @endif
    </x-v2.form-card>
</div>
