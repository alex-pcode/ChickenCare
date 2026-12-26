@php($skel = $skel ?? false)
@php($playWelcomeAnimation = $playWelcomeAnimation ?? false)

<div class="dashboard-hero">
    @if (! $skel)
        <div class="dashboard-hero__corner-badge" aria-hidden="true">
            <span class="dashboard-hero__corner-badge-icon">👋</span>
        </div>
    @endif
    <div class="dashboard-hero__media">
        @if ($skel)
            <x-ui.skel block="block" style="width:100%;height:14rem;border-radius:1rem;" />
        @else
            {{-- The waving WebP plays once per load. To avoid replaying it on every
                 dashboard visit, default to the animated source but synchronously
                 downgrade to a static last-frame poster unless this is the first
                 view after login ($playWelcomeAnimation) or the client cooldown has
                 elapsed. The inline script runs during parse, before the animation
                 starts, so a downgrade shows no wave. --}}
            <img
                id="dashboard-welcome-image"
                src="/images/cute-chicken-waving-.webp"
                data-still-src="/images/cute-chicken-waving-still.webp"
                data-play-welcome="{{ $playWelcomeAnimation ? '1' : '0' }}"
                alt="{{ __('dashboard.welcome.heading', ['name' => $displayName]) }}"
                class="dashboard-hero__image dashboard-hero__image--animated"
            >
            <script>
                (function () {
                    var img = document.getElementById('dashboard-welcome-image');
                    if (!img) { return; }
                    var COOLDOWN_MS = 6 * 60 * 60 * 1000; // replay at most every 6h for long-lived sessions
                    var KEY = 'dashboardWelcomeShownAt';
                    var forcePlay = img.dataset.playWelcome === '1';
                    var last = 0;
                    try { last = parseInt(localStorage.getItem(KEY) || '0', 10) || 0; } catch (e) {}
                    var cooldownElapsed = (Date.now() - last) > COOLDOWN_MS;
                    if (forcePlay || cooldownElapsed) {
                        try { localStorage.setItem(KEY, String(Date.now())); } catch (e) {}
                        // leave the animated src in place so it plays from the first frame
                    } else {
                        img.src = img.dataset.stillSrc;
                    }
                })();
            </script>
        @endif
    </div>

    <div class="dashboard-hero__side">
        <div class="dashboard-hero__status" role="status">
            <div class="dashboard-hero__status-text">
                @if ($skel)
                    <h1 class="dashboard-hero__status-title"><x-ui.skel block="hero" /></h1>
                @else
                    @php($percentage = $progress['percentage'] ?? 0)
                    @php($welcomeKey = $percentage >= 100 ? 'complete' : ($percentage > 0 ? 'progress' : 'start'))
                    <h1 class="dashboard-hero__status-title gradient-text">{{ __('dashboard.welcome.heading', ['name' => $displayName]) }}</h1>
                    <p class="dashboard-hero__status-message">{{ __('dashboard.welcome.messages.' . $welcomeKey, ['percentage' => $percentage]) }}</p>
                @endif
            </div>
        </div>

        @if (! $skel && $recentActivity->isNotEmpty())
            <div class="dashboard-hero__activity"
                 x-data="{
                    page: 0,
                    perPage: 3,
                    items: {{ Js::from($recentActivity->map(fn($item) => [
                        'type' => $item['type'],
                        'description' => $item['description'],
                        'date' => $item['date']->translatedFormat('d. M Y.'),
                    ])) }},
                    get totalPages() { return Math.ceil(this.items.length / this.perPage); },
                    get visible() { return this.items.slice(this.page * this.perPage, (this.page + 1) * this.perPage); },
                    prev() { if (this.page > 0) this.page--; },
                    next() { if (this.page < this.totalPages - 1) this.page++; },
                 }">
                <div class="dashboard__activity-header">
                    <h2 class="dashboard__section-title">{{ __('dashboard.recent_activity.heading') }}</h2>
                    <div class="dashboard-hero__activity-nav">
                        <button class="dashboard-hero__activity-arrow" :disabled="page === 0" @click="prev()" aria-label="Previous">&#8249;</button>
                        <span class="dashboard-hero__activity-page" x-text="(page + 1) + ' / ' + totalPages"></span>
                        <button class="dashboard-hero__activity-arrow" :disabled="page >= totalPages - 1" @click="next()" aria-label="Next">&#8250;</button>
                    </div>
                </div>
                <ul class="dashboard__activity-list" role="list">
                    <template x-for="(item, i) in visible" :key="page + '-' + i">
                        <li class="dashboard__activity-item">
                            <span class="dashboard__activity-badge" x-text="item.type"></span>
                            <span class="dashboard__activity-description" x-text="item.description"></span>
                            <time class="dashboard__activity-date" x-text="item.date"></time>
                        </li>
                    </template>
                </ul>
            </div>
        @endif
    </div>
</div>
