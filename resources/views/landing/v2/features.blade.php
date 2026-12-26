@php
    $shots = [
        'savings' => ['title' => 'Savings', 'desktop' => asset('screenshots/savings%20desktop.webp'), 'mobile' => asset('screenshots/savings%20mobile.webp')],
        'expenses' => ['title' => 'Expenses', 'desktop' => asset('screenshots/expenses%20desktop.webp'), 'mobile' => asset('screenshots/expenses%20mobile.webp')],
        'feed' => ['title' => 'Feed', 'desktop' => asset('screenshots/feed%20desktop.webp'), 'mobile' => asset('screenshots/feed%20mobile.webp')],
        'flock' => ['title' => 'Flock', 'desktop' => asset('screenshots/flock%20desktop.webp'), 'mobile' => asset('screenshots/flock%20mobile.webp')],
        'sales' => ['title' => 'Sales', 'desktop' => asset('screenshots/crm%20desktop.webp'), 'mobile' => asset('screenshots/crm%20mobile.webp')],
    ];
    $open = fn (string $key): string => '$dispatch(\'open-fullscreen\', { src: window.innerWidth < 768 ? \''.$shots[$key]['mobile'].'\' : \''.$shots[$key]['desktop'].'\', alt: \''.$shots[$key]['title'].' screen in ChickenCare\', title: \''.$shots[$key]['title'].'\' })';
@endphp

<section id="features" class="lv2-features">
    <div class="lv2-wrap">
        <h2 class="lv2-title">Log it once. It does the sums.</h2>

        <div class="lv2-bento">
            <article class="lv2-card lv2-card--savings">
                <div class="lv2-card__copy">
                    <h3>Were they worth it?</h3>
                    <p>What your eggs would have cost at the shop, minus what you spent. One honest number, good or bad.</p>
                </div>
                <button type="button" class="lv2-shot lv2-shot--tiles" @click="{{ $open('savings') }}" aria-label="Open the full Savings screen">
                    <span class="lv2-tiles lv2-tiles--four" role="img" aria-label="Example: 1,272 eggs, $381.60 saved, $322.49 invested, $59.11 net savings">
                        @foreach (range(1, 4) as $tile)
                            <picture>
                                <source media="(max-width: 767px)" srcset="{{ asset("images/v2/tile-savings-{$tile}-sm.webp") }}" width="228" height="139">
                                <img src="{{ asset("images/v2/tile-savings-{$tile}.webp") }}" alt="" width="367" height="139" loading="lazy">
                            </picture>
                        @endforeach
                    </span>
                </button>
            </article>

            <article class="lv2-card lv2-card--expenses">
                <div class="lv2-card__copy">
                    <h3>Where the money goes</h3>
                    <p>Eight categories, from feed to vet bills. The fence always costs more than you remember.</p>
                </div>
                <button type="button" class="lv2-shot" @click="{{ $open('expenses') }}" aria-label="Open the full Expenses screen">
                    <picture>
                        <source media="(max-width: 767px)" srcset="{{ asset('images/v2/shot-expenses-sm.webp') }}" width="420" height="250">
                        <img src="{{ asset('images/v2/shot-expenses.webp') }}" alt="Expenses split into start-up, equipment, birds and feed" width="784" height="472" loading="lazy">
                    </picture>
                </button>
            </article>

            <article class="lv2-card lv2-card--flock">
                <img class="lv2-card__coop" src="{{ asset('images/v2/coop.webp') }}" alt="" width="810" height="760" loading="lazy">
                <div class="lv2-card__copy">
                    <h3>Who's laying, who's loafing</h3>
                    <p>Birds in batches by breed and age, with health checks and vaccinations on one timeline.</p>
                </div>
                <button type="button" class="lv2-shot lv2-shot--tiles" @click="{{ $open('flock') }}" aria-label="Open the full Flock screen">
                    <span class="lv2-tiles lv2-tiles--three" role="img" aria-label="Example: 7 laying, 14 not laying, 1 brooding">
                        @foreach (range(1, 3) as $tile)
                            <img src="{{ asset("images/v2/tile-flock-{$tile}.webp") }}" alt="" width="196" height="139" loading="lazy">
                        @endforeach
                    </span>
                </button>
            </article>

            <article class="lv2-card lv2-card--feed">
                <div class="lv2-card__copy">
                    <h3>What a bag really buys</h3>
                    <p>Feed cost per bird, month by month, as the flock grows and shrinks.</p>
                </div>
                <button type="button" class="lv2-shot" @click="{{ $open('feed') }}" aria-label="Open the full Feed screen">
                    <picture>
                        <source media="(max-width: 767px)" srcset="{{ asset('images/v2/shot-feed-sm.webp') }}" width="330" height="220">
                        <img src="{{ asset('images/v2/shot-feed.webp') }}" alt="Feed cost chart. June 2025: $0.36 per bird, $9.00 total, 19 birds" width="570" height="308" loading="lazy">
                    </picture>
                </button>
            </article>

            <article class="lv2-card lv2-card--sales">
                <div class="lv2-card__copy">
                    <h3>Who's buying</h3>
                    <p>Customers, sales and the eggs you gave away because they're neighbours.</p>
                </div>
                <button type="button" class="lv2-shot lv2-shot--tiles" @click="{{ $open('sales') }}" aria-label="Open the full Sales screen">
                    <span class="lv2-tiles" role="img" aria-label="Example: 3 customers, 6 sales, $8.57 revenue, 32 eggs sold">
                        @foreach (range(1, 4) as $tile)
                            <img src="{{ asset("images/v2/tile-sales-{$tile}.webp") }}" alt="" width="236" height="138" loading="lazy">
                        @endforeach
                    </span>
                </button>
            </article>
        </div>
    </div>
</section>
