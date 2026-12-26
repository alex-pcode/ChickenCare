@php
    $perchHens = ['happy', 'notes', 'happy', 'shrug', 'happy', 'happy', 'wallet', 'happy', 'notes', 'shrug', 'happy', 'happy'];
@endphp

<section class="lv2-calc" x-intersect.once.margin.-200px="calcSeen = true" :class="{ 'is-ready': calcSeen }">
    <div class="lv2-calc__main">
        <div class="lv2-calc__copy">
            <h2>What does your egg cost?</h2>
            <p class="lv2-calc__lead">A rough guess, before you log a thing.</p>

            <p class="lv2-sentence">
                I spent
                <select x-model.number="setup" @change="touched = true" aria-label="Setup cost">
                    <option value="50">$50 on a hand-me-down coop</option>
                    <option value="200" selected>$200 on a basic coop</option>
                    <option value="500">$500 on a proper coop</option>
                    <option value="1000">$1,000 on a hen palace</option>
                </select>
                and <span x-text="hens === 1 ? 'my one hen gets' : `my ${hens} hens get`">my 5 hens get</span>
                <select x-model="feed" @change="touched = true" aria-label="Feed">
                    <option value="budget">scraps and free range.</option>
                    <option value="standard" selected>standard layer feed.</option>
                    <option value="premium">organic feed and treats.</option>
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
                    <span class="lv2-stamp__label">Year one</span>
                    <strong x-text="price">&nbsp;</strong>
                    <span class="lv2-stamp__label">per egg</span>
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
                Drag the egg to add hens
            </p>
            <div class="lv2-perch__beam" aria-hidden="true"></div>
            <input type="range" min="1" max="12" step="1" x-model.number="hens" @input="dragged = touched = true" aria-label="Number of hens" :aria-valuetext="henLabel">
        </div>

        <div class="lv2-perch__foot">
            <p>
                <span x-text="total">$410</span> in setup and feed, over <span x-text="estimate.eggs.toLocaleString('en-US')">1,320</span> eggs. An estimate from averages.
                <a href="{{ route('costs') }}">See the full calculator</a>
            </p>
        </div>
    </div>
</section>
