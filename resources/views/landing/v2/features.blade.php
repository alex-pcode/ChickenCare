@php
    $shots = [
        'savings' => ['title' => 'Savings', 'desktop' => asset('images/v2/full-savings-desktop.webp'), 'mobile' => asset('images/v2/full-savings-mobile.webp')],
        'expenses' => ['title' => 'Expenses', 'desktop' => asset('images/v2/full-expenses-desktop.webp'), 'mobile' => asset('images/v2/full-expenses-mobile.webp')],
        'feed' => ['title' => 'Feed', 'desktop' => asset('images/v2/full-feed-desktop.webp'), 'mobile' => asset('images/v2/full-feed-mobile.webp')],
        'flock' => ['title' => 'Flock', 'desktop' => asset('images/v2/full-flock-desktop.webp'), 'mobile' => asset('images/v2/full-flock-mobile.webp')],
        'sales' => ['title' => 'Sales', 'desktop' => asset('images/v2/full-sales-desktop.webp'), 'mobile' => asset('images/v2/full-sales-mobile.webp')],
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
                <button type="button" class="lv2-shot" @click="{{ $open('savings') }}" aria-label="Open the full Savings screen">
                    <picture>
                        <source media="(max-width: 767px)" srcset="{{ asset('images/v2/shot-savings-sm.webp') }}" width="640" height="627">
                        <img src="{{ asset('images/v2/shot-savings.webp') }}" alt="One month of savings: 1,830 eggs worth $640.50, $323.00 spent, $317.50 net savings" width="1752" height="303" loading="lazy">
                    </picture>
                </button>
            </article>

            <article class="lv2-card lv2-card--expenses">
                <div class="lv2-card__copy">
                    <h3>Where the money goes</h3>
                    <p>Eight categories, from feed to vet bills. The fence always costs more than you remember.</p>
                </div>
                <button type="button" class="lv2-shot" @click="{{ $open('expenses') }}" aria-label="Open the full Expenses screen">
                    <picture>
                        <source media="(max-width: 767px)" srcset="{{ asset('images/v2/shot-expenses-sm.webp') }}" width="640" height="817">
                        <img src="{{ asset('images/v2/shot-expenses.webp') }}" alt="Expenses by category: feed $4,213.75, start-up $2,713.00, birds $1,448.00, supplies $1,276.60" width="1108" height="761" loading="lazy">
                    </picture>
                </button>
            </article>

            <article class="lv2-card lv2-card--flock">
                <img class="lv2-card__coop" src="{{ asset('images/v2/coop.webp') }}" alt="" width="810" height="760" loading="lazy">
                <div class="lv2-card__copy">
                    <h3>Who's laying, who's loafing</h3>
                    <p>Birds in batches by breed and age, with health checks and vaccinations on one timeline.</p>
                </div>
                <button type="button" class="lv2-shot" @click="{{ $open('flock') }}" aria-label="Open the full Flock screen">
                    <picture>
                        <source media="(max-width: 767px)" srcset="{{ asset('images/v2/shot-flock-sm.webp') }}" width="640" height="503">
                        <img src="{{ asset('images/v2/shot-flock.webp') }}" alt="Batches of birds with breed, count and laying status" width="1200" height="485" loading="lazy">
                    </picture>
                </button>
            </article>

            <article class="lv2-card lv2-card--feed">
                <div class="lv2-card__copy">
                    <h3>What a bag really buys</h3>
                    <p>Feed cost per bird, month by month, as the flock grows and shrinks.</p>
                </div>
                <button type="button" class="lv2-shot" @click="{{ $open('feed') }}" aria-label="Open the full Feed screen">
                    <picture>
                        <source media="(max-width: 767px)" srcset="{{ asset('images/v2/shot-feed-sm.webp') }}" width="640" height="557">
                        <img src="{{ asset('images/v2/shot-feed.webp') }}" alt="Chart of feed cost per bird, total cost and flock size for each month of 2026" width="1286" height="565" loading="lazy">
                    </picture>
                </button>
            </article>

            <article class="lv2-card lv2-card--sales">
                <div class="lv2-card__copy">
                    <h3>Who's buying</h3>
                    <p>Customers, sales and the eggs you gave away because they're neighbours.</p>
                </div>
                <button type="button" class="lv2-shot" @click="{{ $open('sales') }}" aria-label="Open the full Sales screen">
                    <picture>
                        <source media="(max-width: 767px)" srcset="{{ asset('images/v2/shot-sales-sm.webp') }}" width="640" height="676">
                        <img src="{{ asset('images/v2/shot-sales.webp') }}" alt="Top customers by revenue, from Corner Street Bakery with $3,105.60 to Laura Bennett with $405.00" width="1108" height="558" loading="lazy">
                    </picture>
                </button>
            </article>
        </div>
    </div>
</section>
