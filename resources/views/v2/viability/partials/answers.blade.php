<section class="v2-card vv2-answers" aria-labelledby="vv2-answers-title">
    <h2 class="v2-title" id="vv2-answers-title">{{ $words['setup'] }}</h2>
    <p class="v2-muted">{{ $words['setup_hint'] }}</p>
    <ul>
        <template x-for="item in answers" x-bind:key="item.step">
            <li>
                <button type="button" x-on:click="go(item.step)">
                    <img alt="" width="48" height="48" x-bind:src="@js(asset('images/v2')) + `/${item.image}.webp`">
                    <span class="v2-sr">{{ $words['change'] }}</span>
                    <span class="vv2-answers__label" x-text="item.label"></span>
                    <strong x-text="item.value"></strong>
                    <span class="vv2-answers__edit" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l1-4.5L16.5 4a2.1 2.1 0 0 1 3 0l.5.5a2.1 2.1 0 0 1 0 3L8.5 19 4 20z" /><path d="M14.5 6l3.5 3.5" /></svg>
                    </span>
                </button>
            </li>
        </template>
    </ul>
</section>
