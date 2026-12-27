{{-- From the calculator's guess to the real thing. Sits inside the calculator, so it can repeat the visitor's own numbers --}}
<section class="pv2-bridge" aria-labelledby="pv2-bridge-title">
    <img class="pv2-bridge__hen" src="{{ asset('images/v2/hen-notes.webp') }}" alt="" width="424" height="640" loading="lazy">
    <div class="pv2-bridge__intro">
        <h2 id="pv2-bridge-title" class="pv2-title">{{ __('ui_v2.public.bridge.title') }}</h2>
        <p>{{ __('ui_v2.public.bridge.sub') }}</p>
    </div>

    <ul class="v2-card pv2-bridge__rows">
        @foreach ([
            'eggs' => ['nav-eggs', 'eggsAWeek(selectedProduction.eggsPerBirdPerWeek)'],
            'feed' => ['nav-feed', 'aMonth(results.monthlyFeedCost)'],
            'payback' => ['nav-savings', 'paybackLabel(results.paybackPeriod)'],
        ] as $row => [$image, $guess])
            <li>
                <img src="{{ asset("images/v2/{$image}.webp") }}" alt="" width="56" height="56" loading="lazy">
                <div>
                    <h3>{{ __("ui_v2.public.bridge.rows.{$row}.title") }}</h3>
                    <p>{{ __("ui_v2.public.bridge.rows.{$row}.text") }}</p>
                </div>
                <p class="pv2-bridge__guess" x-show="finished && showResults" x-cloak>
                    <span>{{ __("ui_v2.public.bridge.rows.{$row}.guess") }}</span>
                    <strong x-text="{{ $guess }}"></strong>
                </p>
            </li>
        @endforeach
    </ul>

    <p class="pv2-bridge__next">{{ __('ui_v2.public.bridge.next') }}</p>
    <div class="pv2-bridge__trail" aria-hidden="true"><i></i><i></i><i></i></div>
</section>
