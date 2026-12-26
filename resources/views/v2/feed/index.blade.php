@extends('layouts.app')

@section('title', __('feed.page.title'))

@section('content')
{{--
    Parts marked data-refresh are fetched again after a save or delete (resources/js/v2-refresh.js).
    The analysis figures and chart come from the feed.stats endpoint, asked again on feed:changed.
--}}
<div class="xf2"
    x-data="{
        success: false,
        errors: [],
        rowErrors: [],
        submitting: false,
        range: '6months',
        loading: true,
        loaded: false,
        run: 0,
        stats: { monthlyCostPerBird: 0, totalPurchased: 0, depletedCost: 0, feedCycles: 0, trends: [] },

        {{-- A rejected save comes back as a list of messages in HTML: keep it out of the table --}}
        holdBack(event) {
            if (event.detail.xhr.status === 422 && this.$root.contains(event.detail.requestConfig?.elt)) {
                event.detail.shouldSwap = false;
                event.detail.isError = true;
            }
        },

        errorsFrom(xhr) {
            const messages = [...new DOMParser().parseFromString(xhr.responseText, 'text/html').querySelectorAll('.form-error')]
                .map((message) => message.textContent);

            return messages.length ? messages : window.ChickenCare.htmx.extractErrors(xhr);
        },

        money(value) {
            return '$' + Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        async fetchStats() {
            const run = ++this.run;
            this.loading = true;
            try {
                const response = await fetch(@js(route('app.feed.stats')) + '?range=' + this.range, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store',
                });
                if (! response.ok) { throw new Error(response.status); }
                const stats = await response.json();
                if (run !== this.run) { return; }
                this.stats = stats;
                this.loaded = true;
                this.$nextTick(() => this.drawCharts());
            } catch (error) {
                console.error('Failed to fetch feed stats', error);
            }
            if (run === this.run) { this.loading = false; }
        },

        setRange(range) {
            this.range = range;
            this.fetchStats();
        },

        drawCharts() {
            if (this.stats.trends.length === 0) { return; }

            [this.$refs.mobileChart, this.$refs.desktopChart].forEach((canvas) => {
                if (! canvas) { return; }

                if (window.Chart?.getChart(canvas)) {
                    window.v2Chart.create(canvas, this.chartConfig(canvas.dataset.kind, false));
                } else if (! canvas.waiting) {
                    // Chart.js loads when the canvas comes near the screen
                    canvas.waiting = true;
                    window.deferChart(canvas, () => canvas.isConnected
                        && window.v2Chart.create(canvas, this.chartConfig(canvas.dataset.kind, true)));
                }
            });
        },

        chartConfig(kind, animate) {
            const phone = kind === 'phone';
            const trends = phone ? this.stats.trends.slice(-6) : this.stats.trends;
            const flock = @js(__('feed.charts.datasets.avg_flock_size'));
            const dollars = (value) => '$' + Number(value).toFixed(2);
            const dataset = (key, label, more) => ({ label, data: trends.map((month) => month[key]), tension: 0.4, pointRadius: 3, pointHoverRadius: 5, ...more });
            const datasets = [dataset('costPerBirdPerMonth', @js(__('feed.charts.datasets.cost_per_bird')), { fill: phone, yAxisID: 'y' })];
            const scales = { y: { ticks: { callback: dollars } } };

            if (! phone) {
                datasets.push(dataset('totalCost', @js(__('feed.charts.datasets.total_cost')), { yAxisID: 'y1' }));
                datasets.push(dataset('avgFlockSize', flock, { yAxisID: 'y1', borderDash: [5, 5] }));
                scales.y.title = { display: true, text: @js(__('feed.charts.axes.cost')) };
                scales.y1 = { position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: @js(__('feed.charts.axes.totals')) } };
            }

            const options = {
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: phone ? { display: false } : { position: 'bottom', labels: { padding: 20 } },
                    tooltip: {
                        callbacks: {
                            label: (item) => phone
                                ? dollars(item.parsed.y) + @js(__('feed.charts.tooltips.per_bird_suffix'))
                                : item.dataset.label + ': ' + (item.dataset.label === flock ? item.parsed.y : dollars(item.parsed.y)),
                        },
                    },
                },
                scales,
            };

            if (! animate || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                options.animation = false;
            }

            return { type: 'line', data: { labels: trends.map((month) => month.month), datasets }, options };
        },
    }"
    x-init="fetchStats()"
    x-on:feed:changed.window="fetchStats()"
    x-on:htmx:before-swap.window="holdBack($event)"
    x-on:htmx:response-error="
        if ($event.detail.xhr.status === 422 && $event.target.closest('#feed-records')) {
            rowErrors = errorsFrom($event.detail.xhr);
        }
    "
    x-on:htmx:before-request="if ($event.target.closest('#feed-records')) { rowErrors = []; }"
    x-on:htmx:after-settle="
        {{-- A row swapped for another takes the focus with it: put it on the new one --}}
        const row = $event.target;
        if (['put', 'patch', 'get'].includes($event.detail.requestConfig?.verb) && row.matches?.('tr[id^=feed-]') && document.activeElement === document.body) {
            (row.querySelector('input') ?? row.querySelector('[data-focus]'))?.focus({ preventScroll: true });
        }
    ">
    <div class="xf2-top">
        @include('feed.partials.hero')

        <div class="xf2-entry">
            @include('feed.partials.banner-success')
            @include('feed.partials.banner-errors', ['list' => 'errors'])
            @include('feed.partials.form')
        </div>
    </div>

    <div class="xf2-records">
        @include('feed.partials.banner-errors', ['list' => 'rowErrors'])

        <div id="feed-records" data-refresh>
            @if ($feeds->total() === 0)
                <x-v2.card>
                    <x-v2.empty :title="__('feed.records.empty_title')" :description="__('feed.records.empty_description')" image="images/v2/hen-shrug-sm.webp" />
                    {{-- The add form's target has to exist before the first entry --}}
                    <table hidden><tbody id="feed-entries-body"></tbody></table>
                </x-v2.card>
            @else
                <x-v2.card :title="__('feed.records.heading')" hx-indicator="#feed-spinner">
                    <p id="feed-spinner" class="htmx-indicator v2-muted" role="status">…</p>
                    @include('feed.partials.records-table')
                </x-v2.card>
            @endif
        </div>
    </div>

    @include('feed.partials.cost-trends-chart')
</div>
@endsection
