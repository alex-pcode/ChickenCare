<section class="lv2-problems">
    <div class="lv2-wrap">
        <h2 class="lv2-title">I didn't know what my chickens cost, so I built this.</h2>
        <p class="lv2-lead">Three things kept going wrong. Here's what ChickenCare does about each one.</p>

        <div class="lv2-problems__grid">
            <article class="lv2-problem">
                <div class="lv2-problem__stage lv2-sums" x-data="{ seen: false }" x-intersect.once.half="seen = true" :class="{ 'is-seen': seen }">
                    <p>
                        <span>You think the feed bag cost</span>
                        <s>$40
                            <svg viewBox="0 0 200 80" preserveAspectRatio="none" fill="none" stroke="currentColor" stroke-width="9" stroke-linecap="round" aria-hidden="true"><path pathLength="1" d="M6 58 C50 44, 90 48, 120 34 C150 22, 172 28, 194 14"/></svg>
                        </s>
                    </p>
                    <p>
                        <span>It was</span>
                        <strong>$67</strong>
                    </p>
                </div>
                <h3>Numbers drift in your head</h3>
                <p class="lv2-problem__text">Memory's a lousy spreadsheet. Every number ends up rounder, cheaper and more flattering than the real one.</p>
                <p class="lv2-fix">Log it when you buy it. ChickenCare remembers the real price.</p>
            </article>

            <article class="lv2-problem">
                <div class="lv2-problem__stage lv2-problem__stage--blue">
                    <img src="{{ asset('images/v2/hen-wallet.webp') }}" alt="" width="415" height="640" loading="lazy">
                </div>
                <h3>You're flying blind on costs</h3>
                <p class="lv2-problem__text">No idea if feed is eating all your egg savings, or if you're actually ahead.</p>
                <p class="lv2-fix">See what you've saved against shop eggs, minus everything you spent.</p>
            </article>

            <article class="lv2-problem">
                <div class="lv2-problem__stage lv2-problem__stage--green">
                    <img src="{{ asset('images/v2/hen-thinking.webp') }}" alt="" width="332" height="480" loading="lazy">
                </div>
                <h3>You're guessing at problems</h3>
                <p class="lv2-problem__text">Can't tell if a slow week means sick birds, bad feed or just winter.</p>
                <p class="lv2-fix">Daily counts show when it dipped. The flock timeline shows what else was going on.</p>
            </article>
        </div>
    </div>
</section>
