<div class="fv2-notice">
    <h3 class="v2-title">{{ __('ui_v2.flock.promo_title') }}</h3>
    <ul>
        @foreach (__('ui_v2.flock.promo_benefits') as $benefit)
            <li>{{ $benefit }}</li>
        @endforeach
    </ul>
    <x-v2.button variant="quiet" size="small" :href="route('app.batches.index')">{{ __('ui_v2.flock.view_manager') }}</x-v2.button>
</div>
