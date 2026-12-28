<section class="lv2-problems">
    <div class="lv2-wrap">
        <h2 class="lv2-title">{{ __('landing.problems.title') }}</h2>
        <p class="lv2-lead">{{ __('landing.problems.lead') }}</p>

        <div class="lv2-problems__grid">
            <article class="lv2-problem">
                <div class="lv2-problem__stage lv2-sums" x-data="{ seen: false }" x-intersect.once.half="seen = true" :class="{ 'is-seen': seen }">
                    <p>
                        <span>{{ __('landing.problems.memory.guess') }}</span>
                        <s>$40
                            <svg viewBox="0 0 200 80" preserveAspectRatio="none" fill="none" stroke="currentColor" stroke-width="9" stroke-linecap="round" aria-hidden="true"><path pathLength="1" d="M6 58 C50 44, 90 48, 120 34 C150 22, 172 28, 194 14"/></svg>
                        </s>
                    </p>
                    <p>
                        <span>{{ __('landing.problems.memory.real') }}</span>
                        <strong>$67</strong>
                    </p>
                </div>
                <h3>{{ __('landing.problems.memory.title') }}</h3>
                <p class="lv2-problem__text">{{ __('landing.problems.memory.text') }}</p>
                <p class="lv2-fix">{{ __('landing.problems.memory.fix') }}</p>
            </article>

            <article class="lv2-problem">
                <div class="lv2-problem__stage lv2-problem__stage--blue">
                    <img src="{{ asset('images/v2/hen-wallet.webp') }}" alt="" width="415" height="640" loading="lazy">
                </div>
                <h3>{{ __('landing.problems.costs.title') }}</h3>
                <p class="lv2-problem__text">{{ __('landing.problems.costs.text') }}</p>
                <p class="lv2-fix">{{ __('landing.problems.costs.fix') }}</p>
            </article>

            <article class="lv2-problem">
                <div class="lv2-problem__stage lv2-problem__stage--green">
                    <img src="{{ asset('images/v2/hen-thinking.webp') }}" alt="" width="332" height="480" loading="lazy">
                </div>
                <h3>{{ __('landing.problems.guessing.title') }}</h3>
                <p class="lv2-problem__text">{{ __('landing.problems.guessing.text') }}</p>
                <p class="lv2-fix">{{ __('landing.problems.guessing.fix') }}</p>
            </article>
        </div>
    </div>
</section>
