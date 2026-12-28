@php
    $perchHens = ['happy', 'notes', 'happy', 'shrug', 'happy', 'happy', 'wallet', 'happy', 'notes', 'shrug', 'happy', 'happy'];
@endphp

<section class="lv2-calc" x-intersect.once.margin.-200px="calcSeen = true" :class="{ 'is-ready': calcSeen }">
    <div class="lv2-calc__main">
        <div class="lv2-calc__copy">
            <h2>{{ __('landing.calculator.title') }}</h2>
            <p class="lv2-calc__lead">{{ __('landing.calculator.lead') }}</p>

            <p class="lv2-sentence">
                {{ __('landing.calculator.spent') }}
                <select x-model.number="setup" @change="touched = true" aria-label="{{ __('landing.calculator.setup_label') }}">
                    @foreach (__('landing.calculator.setup') as $cost => $label)
                        <option value="{{ $cost }}" @selected($cost === 200)>{{ $label }}</option>
                    @endforeach
                </select>
                {{ __('landing.calculator.and') }} <span x-text="counted(text.hens_get, hens)">{{ str_replace(':count', '5', __('landing.js.hens_get.other')) }}</span>
                <select x-model="feed" @change="touched = true" aria-label="{{ __('landing.calculator.feed_label') }}">
                    @foreach (__('landing.calculator.feed') as $feed => $label)
                        <option value="{{ $feed }}" @selected($feed === 'standard')>{{ $label }}</option>
                    @endforeach
                </select>
            </p>
        </div>

        <div class="lv2-calc__stage">
            <div class="lv2-calc__mascot" aria-hidden="true">
                @foreach (['coin', 'happy', 'shrug', 'wallet'] as $mood)
                    <img src="{{ asset("images/v2/hen-{$mood}.webp") }}" alt="" height="640" loading="lazy" :class="{ 'is-on': mood.image === '{{ $mood }}' }">
                @endforeach
            </div>

            <div class="lv2-egg lv2-calc__egg">
                <p class="lv2-stamp" x-ref="stamp" aria-live="polite" aria-atomic="true">
                    <span class="lv2-stamp__label">{{ __('landing.calculator.year_one') }}</span>
                    <strong x-text="price">&nbsp;</strong>
                    <span class="lv2-stamp__label">{{ __('landing.calculator.per_egg') }}</span>
                </p>
            </div>

            <p class="lv2-calc__verdict" x-text="mood.verdict">&nbsp;</p>
        </div>
    </div>

    <div class="lv2-perch">
        <div class="lv2-perch__track">
            <div class="lv2-perch__hens" aria-hidden="true">
                @foreach ($perchHens as $index => $pose)
                    <img
                        src="{{ asset("images/v2/hen-{$pose}-sm.webp") }}"
                        alt=""
                        height="240"
                        class="{{ $index % 3 === 1 ? 'is-flipped' : '' }}"
                        style="--i: {{ $index }}"
                        :class="{ 'is-on': calcSeen && hens > {{ $index }} }"
                    >
                @endforeach
            </div>
            <p class="lv2-perch__hint" :class="{ 'is-done': dragged }" :style="`--i: ${hens - 1}`" style="--i: 4" aria-hidden="true">
                <svg viewBox="0 0 48 40" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M44 6 C26 6, 12 14, 8 33"/><path d="M2 24 L8 34 L18 28"/></svg>
                {{ __('landing.calculator.drag') }}
            </p>
            <div class="lv2-perch__beam" aria-hidden="true"></div>
            <input type="range" min="1" max="12" step="1" x-model.number="hens" @input="dragged = touched = true" aria-label="{{ __('landing.calculator.hens_label') }}" :aria-valuetext="henLabel">
        </div>

        <div class="lv2-perch__foot">
            <p>
                <span x-text="total">$410</span> {{ __('landing.calculator.total_note') }} <span x-text="estimate.eggs.toLocaleString('en-US')">1320</span> {{ __('landing.calculator.eggs_note') }}
                <a href="{{ route('costs') }}">{{ __('landing.calculator.full') }}</a>
            </p>
        </div>
    </div>
</section>
