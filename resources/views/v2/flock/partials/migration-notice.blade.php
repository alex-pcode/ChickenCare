<div class="fv2-notice" role="status">
    <p>{{ __('ui_v2.flock.migration_notice', ['count' => $profile->hens + $profile->roosters + $profile->chicks]) }}</p>
    <x-v2.button variant="quiet" size="small" :href="route('app.batches.index')">{{ __('ui_v2.flock.start_batches') }}</x-v2.button>
</div>
