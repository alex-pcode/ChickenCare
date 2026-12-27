# Frontend Architecture

## Two Interfaces: v1 and v2

Both use the same routes and controllers. v2 is the default; v1 is kept and not linked from anywhere.

- **Choosing:** `APP_UI_VERSION` sets the default. `?ui=v1` or `?ui=v2` on any address stores a personal choice in the `chickencare_ui` cookie.
- **Views:** with v2 on, `UseUiVersion` searches `resources/views/v2` before `resources/views`. `view('expenses.index')` finds the v2 page, and a view without a v2 version falls back to the old one. `UseUiVersion::isV2()` is for controllers whose v2 page needs other data.
- **Eggs and dashboard** have separate v2 controllers and views (`eggs/v2`, `dashboard/v2`).
- **Components:** v2 pages use `<x-v2.*>` (`resources/views/components/v2`), styled in `resources/scss/v2`.
- **Refreshing figures:** after a save, `v2-refresh.js` fetches the parts marked `data-refresh` again. How to use it is at the top of that file.
- **Switching** empties the browser's saved pages (`ui-version.js`), but never the offline queue.

A change to shared behaviour has to work in both.

## Component Organization

The v1 views. `resources/views/v2` has the same folders.

```
resources/views/
├── layouts/
│   ├── app.blade.php                # Authenticated layout
│   └── guest.blade.php              # Public layout
├── components/
│   ├── ui/                          # stat-card, progress-card, empty-state, flash, timeline, chart,
│   │                                #   breadcrumbs, comparison-card, confirm-dialog, metric-display,
│   │                                #   summary-card, theme-toggle, toast, skel, pwa-banner
│   ├── v2/                          # The v2 component set
│   ├── forms/                       # input, select, textarea, date-input, form-card, form-group, form-row, submit-button, errors
│   ├── tables/                      # data-table, pagination
│   ├── modals/                      # modal, confirm-delete
│   ├── layout/                      # sidebar, navbar, page-header, section, mobile-dock
│   └── premium-gate.blade.php
├── dashboard/                       # index + partials/ (financial-overview, production-chart,
│                                    #   production-metrics, recent-activity, revenue-trend,
│                                    #   setup-progress, welcome-header)
├── eggs/                            # index + partials/ (backfill-modal, delete-confirm-modal,
│                                    #   duplicate-confirm, edit-form, entry-row, set-goal-cta, table)
├── flock/                           # index + partials/ (batch-promo, event-form, event-row,
│                                    #   flock-overview, migration-notice, overview-stats, timeline)
├── batches/                         # create, edit, index, show + partials/ (batches-table,
│                                    #   composition-modal, death-form, death-row, deaths-form,
│                                    #   deaths-history-table, deaths-section, event-form,
│                                    #   event-row, laying-date-modal, timeline-event-row)
├── expenses/                        # index + partials/ (banner-errors, banner-success,
│                                    #   breakdown-chart, category-summary, edit-form, entry-row,
│                                    #   hero, records-table, table)
├── feed/                            # index + partials/ (banner-errors, banner-success,
│                                    #   cost-calculator, cost-trends-chart, edit-form, entry-row,
│                                    #   hero, period-breakdown, records-table, stat-cards, table)
├── customers/                       # index + partials/ (edit-form, entry-row, table)
├── sales/                           # index, reports + partials/ (edit-form, entry-row,
│                                    #   report-results, table)
├── crm/                             # index + partials/
├── savings/                         # index + partials/ (analysis, custom-period,
│                                    #   financial-summary, hero, lifetime-impact, preferences)
├── viability/                       # index + partials/ (results)
├── import/                          # index
├── account/                         # index + partials/ (tab-billing, tab-goals,
│                                    #   tab-profile, tab-security)
├── app/                             # components-showcase, placeholder + showcase-tabs/
├── partials/                        # premium-gate
├── auth/                            # login, register, forgot-password, reset-password,
│                                    #   confirm-password, verify-email
└── welcome.blade.php                # Landing / root page
```

## SCSS Organization

```
resources/scss/
├── app.scss                          # Main entry — imports all partials
├── _variables.scss                   # Colors, spacing, typography, shadows
├── _mixins.scss                      # Neumorphic, card, form mixins
├── _base.scss                        # Reset, global typography
├── _layout.scss                      # App shell, sidebar, navbar, grid
├── _animations.scss                  # HTMX swap transitions, fade, slide
├── _dark-mode.scss                   # Dark theme of v1
├── v2/                               # UI v2: tokens, shell, controls, panels, pages/
├── pages/                            # Landing and privacy pages
├── components/
│   ├── _badges.scss
│   ├── _buttons.scss
│   ├── _cards.scss
│   ├── _flash.scss
│   ├── _forms.scss
│   ├── _modals.scss
│   ├── _neumorphic.scss
│   ├── _pagination.scss
│   ├── _shiny-cta.scss
│   ├── _showcase.scss
│   ├── _tables.scss
│   ├── _timeline.scss
│   └── _toast.scss, _skeleton.scss, _empty-state.scss, _pwa-banner.scss
└── features/
    ├── _account.scss
    ├── _auth.scss
    ├── _batches.scss
    ├── _crm.scss
    ├── _dashboard.scss, _dashboard-v2.scss
    ├── _egg-counter.scss, _eggs-v2.scss
    ├── _expenses.scss
    ├── _feed.scss
    ├── _flock.scss
    ├── _import.scss
    ├── _sales.scss
    ├── _savings.scss
    └── _viability.scss
```

## Blade Component Pattern

```php
{{-- resources/views/components/forms/input.blade.php --}}
@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => '',
    'required' => false,
    'placeholder' => '',
])

<div class="form-group @error($name) form-group--error @enderror">
    @if($label)
        <label for="{{ $name }}" class="form-label">
            {{ $label }}
            @if($required)<span class="form-label__required" aria-hidden="true">*</span>@endif
        </label>
    @endif

    <input
        type="{{ $type }}"
        id="{{ $name }}"
        name="{{ $name }}"
        value="{{ old($name, $value) }}"
        placeholder="{{ $placeholder }}"
        {{ $required ? 'required' : '' }}
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->merge(['class' => 'form-input']) }}
    >

    @error($name)
        <p class="form-error" id="{{ $name }}-error" role="alert">{{ $message }}</p>
    @enderror
</div>
```

## State Management

No client-side state library. The server is the single source of truth:

- **Page state** — Blade receives data from controller via `compact()`
- **Form state** — a rejected htmx save leaves the form as it was; `old()` restores input after a full page load
- **Flash messages** — `session()->flash()`, or a toast through `HX-Trigger`
- **Unsent saves** — the offline queue (see `pwa.md`)
- **Tab state** — URL query parameter `?tab=events`
- **Modal state** — Alpine.js `x-data` or HTMX loads content on demand
- **Filter/search state** — URL query parameters

## Routing

The main routes; `routes/web.php` has them all.

```php
// routes/web.php

Route::get('/', fn () => view('welcome'))->name('landing');

require __DIR__.'/auth.php';

Route::middleware(['auth'])->prefix('app')->name('app.')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');

    // Import
    Route::get('/import', [ImportController::class, 'index'])->name('import.index');
    Route::post('/import', [ImportController::class, 'store'])->name('import.store');

    // Eggs (free tier)
    Route::resource('eggs', EggEntryController::class)->except(['create', 'edit', 'show']);
    Route::get('eggs/backfill-form', [EggEntryController::class, 'backfillForm']);
    Route::post('eggs/backfill', [EggEntryController::class, 'backfill']);
    Route::get('eggs/{egg}/edit-form', [EggEntryController::class, 'editForm']);
    Route::get('eggs/{egg}/row', [EggEntryController::class, 'show']);
    Route::get('eggs/{egg}/delete-confirm', [EggEntryController::class, 'deleteConfirm']);

    // Account (free tier)
    Route::get('account', [AccountController::class, 'index'])->name('account.index');
    Route::patch('account/profile', [AccountController::class, 'updateProfile']);
    Route::patch('account/preferences', [AccountController::class, 'updatePreferences']);
    Route::post('account/password-reset-link', [AccountController::class, 'sendPasswordResetLink']);

    // Premium routes
    Route::middleware('premium')->group(function () {
        Route::get('crm', [CrmController::class, 'index'])->name('crm.index');
        Route::resource('expenses', ExpenseController::class)->except(['create', 'edit', 'show']);
        Route::resource('feed', FeedInventoryController::class)->except(['create', 'edit', 'show']);

        Route::resource('batches', FlockBatchController::class);
        Route::resource('batches.events', BatchEventController::class)->only(['store', 'update', 'destroy']);
        Route::resource('batches.deaths', DeathRecordController::class)->only(['store', 'update', 'destroy']);
        // Batch modals and inline updates
        Route::get('batches/{batch}/composition-modal', [FlockBatchController::class, 'compositionModal']);
        Route::patch('batches/{batch}/composition', [FlockBatchController::class, 'updateComposition']);
        Route::get('batches/{batch}/laying-date-modal', [FlockBatchController::class, 'layingDateModal']);
        Route::patch('batches/{batch}/laying-date', [FlockBatchController::class, 'updateLayingDate']);
        Route::get('batches/{batch}/deaths', [DeathRecordController::class, 'index']);

        Route::resource('customers', CustomerController::class)->except(['show']);
        Route::resource('sales', SaleController::class)->except(['create', 'edit', 'show']);
        Route::get('sales/reports', [SalesReportController::class, 'index'])->name('sales.reports');

        Route::get('savings', [SavingsController::class, 'index'])->name('savings.index');
        Route::patch('savings/preferences', [SavingsPreferencesController::class, 'update']);
        Route::get('viability', [ViabilityController::class, 'index'])->name('viability.index');

        // Flock profile and events
        Route::get('flock', [FlockProfileController::class, 'index'])->name('flock.index');
        Route::post('flock', [FlockProfileController::class, 'store'])->name('flock.store');
        Route::put('flock', [FlockProfileController::class, 'update'])->name('flock.update');
        Route::resource('flock/events', FlockEventController::class)
            ->only(['store', 'update', 'destroy'])->names('flock.events');
    });
});
```

## App Layout

```html
{{-- resources/views/layouts/app.blade.php --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }} — @yield('title', 'Dashboard')</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body hx-boost:inherited="true">
    <div class="app-layout">
        <x-layout.sidebar />
        <main class="app-layout__main">
            <x-layout.navbar />
            <x-ui.flash />
            <div class="app-layout__content" id="main-content">
                @yield('content')
            </div>
        </main>
    </div>
    <div id="modal-container" aria-live="polite"></div>
</body>
</html>
```

**`hx-boost:inherited="true"` on `<body>`** (htmx 4 hands an attribute down only when it says so; this is the only one that does) — all `<a href>` and `<form>` submissions within the layout are intercepted by HTMX and issued as AJAX `GET`/`POST` requests. HTMX then swaps the `<body>` content in place, so CSS, JS, fonts, and Alpine state are not re-parsed on navigation. Server-side routing and controllers are unchanged — the server still returns full HTML pages; `hx-boost` is transparent to PHP. Exempt individual links/forms with `hx-boost="false"` if they must full-reload (e.g. third-party redirects, file downloads).

## Scripts

| File in `resources/js` | What it does |
|---|---|
| `app.js` | Entry point: htmx and Alpine setup, errors, skeletons, link prefetch, charts |
| `htmx-adapter.js` | The only file that knows htmx's event names and details |
| `htmx-csrf.js` | Sends the CSRF token with every htmx request |
| `history-cache.js` | Back and Forward from saved copies |
| `offline-queue.js` | Keeps saves made offline and sends them later |
| `v2-refresh.js`, `v2-charts.js` | Refreshing figures and drawing charts in v2 |
| `dashboard-v2.js`, `eggs-v2.js`, `landing-v2.js` | Behaviour of single v2 pages |
| `ui-version.js` | Empties saved pages when switching between v1 and v2 |

## JavaScript Entry Point

The app runs on **htmx 4** (`htmx.org` 4.x with its `hx-history-cache` extension, no htmx 2 compatibility layer). Scripts and views never name htmx events or read their details directly: they go through `resources/js/htmx-adapter.js` (on `window.ChickenCare.htmx` for views). Inline bindings use htmx 4's names (`hx-on::before:request`, `x-on:htmx:finally:request`).

`hx-on` runs as plain JavaScript and cannot reach Alpine state: `errors = …` there creates a global that no banner sees. Use `x-on:htmx:…` with `$event` for that (`HtmxErrorPolicyTest` checks it).

```javascript
// resources/js/app.js
import htmx from 'htmx.org';
import Alpine from 'alpinejs';
import { applyHtmxConfig, cancelSwap, goesToErrorArea, isSignedOut, onHtmx, responseOf } from './htmx-adapter.js';

window.htmx = htmx;
applyHtmxConfig(htmx);   // view transitions, no timeout, error answers not swapped
window.Alpine = Alpine;

onHtmx('beforeSwap', (evt) => {
    // Error answers stay out of the page, except messages for a form's own error area
    if (responseOf(evt).status >= 400 && !goesToErrorArea(evt)) {
        cancelSwap(evt);
    }
});

// The sign-in has ended: before anything is swapped in or reported as saved
onHtmx('beforeResponse', (evt) => {
    if (isSignedOut(evt)) {
        evt.preventDefault();
        window.location.href = '/login';
    }
});

Alpine.start();
```

Where htmx 4 differs from htmx 2, and how the app keeps the old behaviour:

| htmx 4 | What the app does |
|---|---|
| `htmx:after:request` comes before the swap and not at all on a failed send | "after request" handlers use `htmx:finally:request` |
| A request that arrives while the element's last one is running: the first one waiting is kept, later ones dropped | Fields that ask again as they change carry `hx-sync="this:queue last"` |
| A view transition skips a `swap:` delay | `keepSwapDelay()` turns the transition off for those requests |
| Back asks the server for the page again (no saved copies) | `history-cache.js` loads the official `hx-history-cache` extension, which keeps the last 10 pages. When there is no copy, controllers answer `HX-History-Restore-Request` with a full page |
| A second submit is queued with the values the form had then | `createSubmitGuard()` drops it while the first is being saved |
| Error answers are swapped by default | See `error-handling-strategy.md` |
| Requests time out after 60 s | `defaultTimeout = 0` |
| `hx-delete` does not send the surrounding form's fields | Add `hx-include="closest form"` if the server needs them (guard test) |

---
