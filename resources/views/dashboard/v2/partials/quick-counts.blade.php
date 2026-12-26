{{-- One-tap answers around the usual number. --}}
@if ($usual)
    <div class="dv2-quick" role="group" aria-label="{{ __('dashboard_v2.logger.quick') }}">
        @foreach (range(max(1, $usual - 2), max(1, $usual - 2) + 4) as $quickCount)
            <button type="button" @click="set({{ $quickCount }})" :aria-pressed="(count === {{ $quickCount }}).toString()"
                    aria-label="{{ trans_choice('eggs_v2.day.logged', $quickCount) }}">{{ $quickCount }}</button>
        @endforeach
    </div>
@endif
