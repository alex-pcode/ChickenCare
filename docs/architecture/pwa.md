# Progressive Web App (PWA)

## Overview

ChickenCare implements PWA capabilities to provide a native app-like experience on mobile devices. It was built in Epic 8 (`docs/stories/8.*.story.md`).

## Install Experience

### Web App Manifest

The `public/manifest.webmanifest` file defines the install metadata for ChickenCare:

| Property | Value | Source |
|----------|-------|--------|
| `name` | `ChickenCare` | Brand name |
| `short_name` | `ChickenCare` | Brand name |
| `description` | ChickenCare helps poultry keepers track eggs, feed, flock health, and expenses from one dashboard. | App description |
| `start_url` | `/app` | Authenticated dashboard route |
| `scope` | `/` | Root scope for future PWA features |
| `display` | `standalone` | Fullscreen without browser chrome |
| `background_color` | `#fafafa` | `$color-neutral-50` from `resources/scss/_variables.scss:22` |
| `theme_color` | `#4a7c59` | `$color-primary` from `resources/scss/_variables.scss:2` |

### Color Token Contract (Critical)

When updating the visual theme, update these values in the manifest:

- **`theme_color`**: Must match `$color-primary` in `resources/scss/_variables.scss`
  - Current value: `#4a7c59` (Farm green)
  - This color appears in the browser address bar and as the splash screen background

- **`background_color`**: Must match `$color-neutral-50` in `resources/scss/_variables.scss`
  - Current value: `#fafafa` (Light neutral)
  - This color appears during app launch before the app shell loads

### Icon Set

PWA icons are served from `public/images/pwa/` and follow Epic 7's unhashed public file contract:

| Icon | Size | Purpose | Path |
|------|------|---------|------|
| Maskable icon | 192x192 | `maskable` | `/images/pwa/icon-192-maskable.png` |
| Maskable icon | 512x512 | `maskable` | `/images/pwa/icon-512-maskable.png` |
| Standard icon | 512x512 | `any` | `/images/pwa/icon-512.png` |
| Apple touch icon | 180x180 | iOS | `/images/pwa/apple-touch-icon.png` |

### Blade Integration

The authenticated app layouts (`layouts/app.blade.php` and `v2/layouts/app.blade.php`) emit the PWA metadata:

```blade
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#4a7c59">
<link rel="apple-touch-icon" href="/images/pwa/apple-touch-icon.png">
```

These tags are placed before the first-paint styles and theme-cookie bootstrap script to ensure no rendering disruption.

## Service Worker

`public/sw.js` handles requests by kind:

| Request | Answer |
|---|---|
| `/build/assets/*` | Saved copy first (hashed file names) |
| A page under `/app`: opened directly, boosted, or requested by Back | Network first. The saved page if the network fails, or after 2.5 s if there is one. Otherwise `/offline` |
| An htmx fragment | Network only. Offline, a small "you are offline" fragment |

- Back requests (`HX-History-Restore-Request`) count as pages, because the answer replaces the whole body.
- **Raise `SW_VERSION` when you change `sw.js`.** The new version clears the old caches, and the app offers a reload.

## Offline Saves

Forms with `data-offline-queue` (eggs, expenses, feed) can be saved without a connection. `resources/js/offline-queue.js` keeps the save in IndexedDB, and the service worker or the page sends it later with a fresh CSRF token.

A save is queued when the browser is offline, or when the request got no answer (`isNetworkFailure()`). Other saving forms, including the loss form on the batch page, say that they need a connection and keep what was typed. What happens when it is sent again:

| Answer | Result |
|---|---|
| Success | Removed from the queue |
| 419 | New token, then tried again |
| 5xx or no connection | Stays queued |
| Other errors, a redirect or a whole page (signed out), a question back to the user | Marked as failed |

**Known problem:** if the connection drops after the server has saved but before the answer arrives, the save is sent again and creates a second record.

## Cache Contracts (Epic 7)

| Asset Type | Path | Cache Policy |
|------------|------|--------------|
| Manifest | `/manifest.webmanifest` | Conservative root-public-file (not immutable) |
| PWA Icons | `/images/pwa/*` | Unhashed media (not immutable) |
| Service Worker | `/sw.js` | Conservative root-public-file (not immutable) |

## Tests

- `resources/js/service-worker.test.js` and `offline-queue.test.js`: which request gets which answer, and every replay outcome
- `tests/Feature/Http/PwaFoundationTest.php`: manifest, icons, layout metadata, `/offline` and the CSRF token endpoint
