{{-- Only the finished landscape can be read month by month --}}
<div class="vv2-land" x-ref="chart" x-bind:tabindex="step === 'result' ? 0 : null" x-bind:role="step === 'result' ? 'slider' : null"
    x-bind:aria-hidden="step !== 'result'" aria-label="{{ $words['landscape'] }}" aria-valuemin="0"
    x-bind:aria-valuemax="target.horizon" x-bind:aria-valuenow="scrub ?? 0" x-bind:aria-valuetext="scrubText"
    x-on:pointermove="scrubTo($event)" x-on:pointerdown="scrubTo($event)" x-on:pointerleave="scrub = null"
    x-on:keydown.right.prevent="scrubBy(1)" x-on:keydown.up.prevent="scrubBy(1)"
    x-on:keydown.left.prevent="scrubBy(-1)" x-on:keydown.down.prevent="scrubBy(-1)"
    x-on:keydown.home.prevent="scrub = 0" x-on:keydown.end.prevent="scrub = target.horizon"
    x-on:blur="scrub = null">
    <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
        <clipPath id="vv2-sky"><path x-bind:d="clipPath(0, land.ground)" /></clipPath>
        <clipPath id="vv2-soil"><path x-bind:d="clipPath(land.ground, 100)" /></clipPath>
        <path class="vv2-land__soil" x-bind:d="clipPath(land.ground, 100)" />
        <path class="vv2-land__hole" clip-path="url(#vv2-soil)" x-bind:d="landPath" />
        <path class="vv2-land__hill" clip-path="url(#vv2-sky)" x-bind:d="landPath" />
    </svg>

    <div class="vv2-land__notes" aria-hidden="true">
        <template x-if="step === 'result'">
            <div>
                <p class="vv2-land__start" x-bind:style="startStyle" x-show="target.start > 0" x-text="money(-target.start)"></p>
                <p class="vv2-land__eggs" x-bind:style="firstEggsStyle" x-show="showsFirstEggs">
                    <img src="{{ asset('images/v2/nav-eggs.webp') }}" alt="" width="32" height="32">{{ $words['first_eggs'] }}
                </p>
                <p class="vv2-land__end" x-bind:class="{ 'is-below': endBalance < 0 }" x-bind:style="endStyle" x-show="scrub === null" x-text="money(endBalance)"></p>
                <template x-for="tick in ticks" x-bind:key="tick.month">
                    <p class="vv2-land__tick" x-bind:class="{ 'is-first': tick.month === 0, 'is-last': tick.last }" x-bind:style="`left:${tick.left}%`" x-text="tick.label"></p>
                </template>
            </div>
        </template>

        {{-- An egg in the ground per question --}}
        <template x-if="! finished">
            <div>
                <template x-for="(name, index) in steps" x-bind:key="name">
                    <i class="vv2-land__egg" x-bind:class="{ 'is-done': index < steps.indexOf(step), 'is-now': name === step }" x-bind:style="`left:${stepLeft(index)}%`"></i>
                </template>
            </div>
        </template>

        <div class="vv2-land__hen" x-bind:style="henStyle">
            @foreach (['thinking', 'happy', 'shrug'] as $hen)
                <img src="{{ asset("images/v2/hen-{$hen}.webp") }}" alt="" x-show="hen === '{{ $hen }}'" @if ($hen !== 'thinking') x-cloak @endif>
            @endforeach
        </div>

        <div class="vv2-land__scrub" x-show="scrub !== null" x-cloak>
            <i x-bind:style="`left:${scrubLeft}%`"></i>
            <b x-bind:style="`left:${scrubLeft}%;top:${scrubTop}%`"></b>
            <p x-bind:style="`left:${scrubLeft}%;transform:translateX(-${scrubLeft}%)`" x-text="scrubText"></p>
        </div>
    </div>
</div>

<div class="vv2-band" x-show="step === 'result'" x-cloak>
    <p><span>{{ $words['left'] }}</span><strong x-text="exact(results.monthlyProfit)"></strong></p>
    <template x-if="ideas.length > 0">
        <button type="button" class="vv2-idea" x-on:click="ideas[0].apply()">
            <span x-text="isProfitable ? @js($words['sooner']) : @js($words['turn_around'])"></span>
            <strong><span x-text="ideas[0].label"></span>: <span x-text="ideas[0].to"></span></strong>
        </button>
    </template>
</div>
