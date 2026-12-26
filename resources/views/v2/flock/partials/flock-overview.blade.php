<div class="fv2-overview">
    @if ($batches->isNotEmpty())
        <ul class="v2-panel__facts">
            @include('flock.partials.overview-stats', ['overviewStats' => $overviewStats])
        </ul>
    @elseif (isset($profile) && ($profile->hens + $profile->roosters + $profile->chicks) > 0)
        @include('flock.partials.migration-notice', ['profile' => $profile])
    @else
        @include('flock.partials.batch-promo')
    @endif
</div>
