<section class="lv2-daily">
    <div class="lv2-wrap lv2-daily__grid">
        <div class="lv2-daily__copy">
            <h2>Your whole job: count the eggs.</h2>
            <p>In the app it's one number and one button. Have a go. Nothing here is saved.</p>

            <div class="lv2-daily__log">
                <p><strong x-text="eggsToday">4</strong> <span x-text="eggsToday === 1 ? 'egg today' : 'eggs today'">eggs today</span></p>
                <button type="button" class="lv2-btn lv2-btn--ink" @click="logged = true" x-text="logged ? 'Logged. Go have breakfast.' : 'Log eggs'">Log eggs</button>
            </div>

            <div class="lv2-week" role="img" :aria-label="logged ? `Example week. Today: ${eggsToday} eggs` : 'Example week. Today not logged yet'">
                <template x-for="(count, index) in week" :key="index">
                    <div class="lv2-week__day"><span x-text="count"></span><i :style="`--h: ${count / 12}`"></i></div>
                </template>
                <div class="lv2-week__day lv2-week__day--today">
                    <span x-text="logged ? eggsToday : '?'">?</span><i :style="`--h: ${logged ? eggsToday / 12 : 0}`"></i>
                    <b>Today</b>
                </div>
            </div>
        </div>

        <div class="lv2-carton">
            @for ($cell = 0; $cell < 12; $cell++)
                <button type="button" class="lv2-carton__well" @click="toggleEgg({{ $cell }})" :aria-pressed="carton[{{ $cell }}]" aria-label="Egg {{ $cell + 1 }}">
                    <span class="lv2-egg lv2-egg--{{ ['buff', 'brown', 'pale', 'blue', 'buff'][($cell * 7) % 5] }}" :class="{ 'is-in': carton[{{ $cell }}] }"></span>
                </button>
            @endfor
        </div>
    </div>
</section>
