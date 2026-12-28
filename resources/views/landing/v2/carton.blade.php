<section class="lv2-daily">
    <div class="lv2-wrap lv2-daily__grid">
        <div class="lv2-daily__copy">
            <h2>{{ __('landing.daily.title') }}</h2>
            <p>{{ __('landing.daily.lead') }}</p>

            <div class="lv2-daily__log">
                <p><strong x-text="eggsToday">4</strong> <span x-text="counted(text.eggs_today, eggsToday)">{{ __('landing.js.eggs_today.other') }}</span></p>
                <button type="button" class="lv2-btn lv2-btn--ink" @click="logged = true" x-text="logged ? text.logged : text.log">{{ __('landing.js.log') }}</button>
            </div>

            <div class="lv2-week" role="img" :aria-label="logged ? text.week_logged.replace(':count', eggsToday) : text.week_open">
                <template x-for="(count, index) in week" :key="index">
                    <div class="lv2-week__day"><span x-text="count"></span><i :style="`--h: ${count / 12}`"></i></div>
                </template>
                <div class="lv2-week__day lv2-week__day--today">
                    <span x-text="logged ? eggsToday : '?'">?</span><i :style="`--h: ${logged ? eggsToday / 12 : 0}`"></i>
                    <b>{{ __('landing.daily.today') }}</b>
                </div>
            </div>
        </div>

        <div class="lv2-carton">
            @for ($cell = 0; $cell < 12; $cell++)
                <button type="button" class="lv2-carton__well" @click="toggleEgg({{ $cell }})" :aria-pressed="carton[{{ $cell }}]" aria-label="{{ __('landing.daily.egg', ['number' => $cell + 1]) }}">
                    <span class="lv2-egg lv2-egg--{{ ['buff', 'brown', 'pale', 'blue', 'buff'][($cell * 7) % 5] }}" :class="{ 'is-in': carton[{{ $cell }}] }"></span>
                </button>
            @endfor
        </div>
    </div>
</section>
