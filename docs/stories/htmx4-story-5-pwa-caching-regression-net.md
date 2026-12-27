# Story: htmx 4 Migration - Boosted Navigation & PWA Caching Regression Net

**Epic:** `docs/stories/htmx4-migration-epic.md` — Story 5 of 7 (Phase A)
**Status:** Done, 26 December 2026 (commit `f4a1315`)
**Ships on:** htmx 2.0.8 (test + documentation only — no production behaviour change)

## User Story

As a developer,
I want today's boosted-navigation, service-worker, and offline-queue behaviour pinned down by characterization tests,
So that htmx 4's removal of history caching produces a failing test instead of a silent PWA regression discovered by users.

---

## Why This Story Exists

htmx 4 **removes DOM-snapshot history caching entirely**. htmx 2.0.8 stores page snapshots in `sessionStorage` (not `localStorage`, as this story first said) and restores them on back navigation; htmx 4 issues a full re-request instead.

The answer to that re-request is fixed in Story 1, which should land first.

ChickenCare has four interlocking pieces built around today's behaviour:

| Component | Role |
|---|---|
| `public/sw.js` | Service worker branching on `HX-Request` / `HX-Boosted`, caching `/app` HTML and immutable assets, replaying queued writes |
| `app/Http/Middleware/SetDynamicResponseCacheHeaders.php` | Marks boosted GETs `private, max-age=5` + `Vary: HX-Request`; everything else `private, no-store` |
| `app/Console/Commands/WarmupRoutes.php` | Pre-warms 11 hot routes using `HX-Request` + `HX-Boosted` headers |
| `resources/js/offline-queue.js` | Enqueues allowlisted writes offline, replays on reconnect |

UI v2 adds `resources/js/v2-history.js`, which exists only to clean up after htmx 2's restored snapshots, and `resources/js/v2-refresh.js`, which refetches parts of a page after a save.

None of these is covered by a test that would notice htmx changing its history strategy. `BoostedNavigationCacheTest` covers three `Cache-Control` cases and nothing else. There is **no** test for the service worker's htmx branching or the `HX-Retarget` / `HX-Reswap` failure detection.

Writing this net **before** the bump is the difference between a red test in CI and a user reporting that back-navigation shows stale data or that offline writes silently vanish.

This story adds coverage only. It changes no production behaviour, so it can run in parallel with Stories 2-4.

---

## Story Context

**Existing System Integration:**
- `public/sw.js` — key branch points verified by file read:
  - `:103-105` `isImmutableAssetRequest()` — `/build/assets/` prefix
  - `:107-111` `isJsonRequest()` — `Accept: application/json`
  - `:113-115` `isHtmxFragmentRequest()` — `HX-Request === 'true' && HX-Boosted !== 'true'`
  - `:117-133` `isAppHtmlRequest()` — `/app` prefix, plus `mode === 'navigate'` OR `HX-Boosted === 'true'` OR `Accept: text/html`
  - `classifyQueuedReplayResponse()`: 419 → `refresh`, 5xx → `retry`, other non-2xx → `failed: HTTP {status}`
  - `:393-395` `response.redirected` → failed (session expired)
  - `:405-407` `HX-Retarget` / `HX-Reswap` present → failed (interactive HTML failure)
  - `:409-411` body matches `/<html[\s>]/i` → failed (session expired)
  - `:416` `buildQueuedRequestBody(fields, csrfToken)` — the queue carries its **own** CSRF token, independent of the inherited `hx-headers` (interacts with Story 3)
- `app/Http/Middleware/SetDynamicResponseCacheHeaders.php:28-33` — the boosted-GET cache branch
- `app/Console/Commands/WarmupRoutes.php:15-27` — the 11 warmed routes
- `tests/Feature/BoostedNavigationCacheTest.php` — 3 existing tests, extended here
- Technology: Laravel 13, PHPUnit 12, htmx 2.0.8, service worker, Redis

**Change Scope (Story 5 only):**
- Extend `BoostedNavigationCacheTest` to pin the full cache-header contract
- New tests for the service worker's htmx branching and replay-outcome classification
- New test asserting `WarmupRoutes` covers the routes it claims
- Document the current back/forward-navigation behaviour as an explicit baseline

**Out of Scope:**
- Any change to `sw.js`, the middleware, the warmup command, or the offline queue
- Adapting anything to htmx 4 — that is Story 6, which will consume this net
- The CSRF mechanism change (Story 3), except for the AC 5 interaction check

---

## Acceptance Criteria

### Functional Requirements — Cache Header Contract

1. **`BoostedNavigationCacheTest` extended** beyond today's three cases to pin the whole matrix:

   | Request | Expected `Cache-Control` | Expected `Vary` |
   |---|---|---|
   | Boosted GET (`HX-Request` + `HX-Boosted`) | `private, max-age=5` | contains `HX-Request` |
   | Direct GET (no htmx headers) | `private, no-store` | — |
   | htmx partial GET (`HX-Request` only) | `private, no-store` | — |
   | Boosted **POST** | `private, no-store` (branch is GET-only) | — |
   | Any response with `ETag` / `Last-Modified` upstream | both headers **removed** (`:21-22`) | — |

   - The POST case and the ETag/Last-Modified removal case are **new** and currently untested
   - Assert `Vary` is *appended* rather than replacing an existing `Vary` (the middleware passes `false` as the third argument at `:30` — that behaviour must be pinned)

2. **`BinaryFileResponse` / `StreamedResponse` skip path** (`:40-43`) covered by a test asserting cache headers are left untouched for those response types

### Functional Requirements — Service Worker Classification

3. **Replay-outcome classification tests.** `classifyQueuedReplayResponse()` in `sw.js` decides whether a replayed offline write succeeded. Cover each branch as a unit-testable function (extract if needed, or test via a JS test harness consistent with Story 2's adapter tests):

   | Input | Expected outcome |
   |---|---|
   | 200, `Content-Type: text/html`, fragment body | `success` |
   | 200, `Content-Type: application/json` | `success` (non-HTML short-circuit at `:399`) |
   | 419 | `refresh` (gets a new token and tries again) |
   | 422 | `failed: HTTP 422` |
   | 500 | `retry: HTTP 500` |
   | 200, `response.redirected === true` | `failed` (session expired) |
   | 200, HTML, `HX-Retarget` present | `failed` (interactive HTML failure) |
   | 200, HTML, `HX-Reswap` present | `failed` (interactive HTML failure) |
   | 200, HTML body containing `<html>` | `failed` (session expired) |

   - **These are the tests that will catch Story 7's error-swap change.** htmx 4 swapping 4xx/5xx by default does not alter the service worker's own classification, but the `<html>` and `HX-Retarget` heuristics are exactly the assumptions most likely to be invalidated. Pin them now.

4. **htmx request-classification tests.** Cover `isHtmxFragmentRequest()` and `isAppHtmlRequest()` against the header combinations the app actually produces:

   | Headers / mode | `isHtmxFragmentRequest` | `isAppHtmlRequest` (`/app` URL) |
   |---|---|---|
   | `HX-Request: true` only | true | depends on `Accept` |
   | `HX-Request: true` + `HX-Boosted: true` | false | true |
   | `mode: navigate`, no htmx headers | false | true |
   | `Accept: text/html`, no htmx headers | false | true |
   | non-`/app` URL, any headers | — | false |
   | `HX-Request: true` + `HX-History-Restore-Request: true` | false | true (after Story 1) |

   - Story 6 must re-run these unchanged: htmx 4 still sends `HX-Request` and `HX-Boosted`, so **any** failure here after the bump is a real regression, not an expected change

5. **Offline-queue CSRF independence.** Assert that a queued request replayed by the service worker carries a CSRF token sourced from `buildQueuedRequestBody`'s `csrfToken` argument (`sw.js:416`), **not** from the inherited `hx-headers` attribute.
   - This proves the offline queue survives Story 3 unchanged
   - If the token in fact originates from the inherited attribute, that is a **Story 3 blocker** and must be reported immediately rather than worked around here

### Functional Requirements — Warmup & Baseline

6. **`WarmupRoutes` coverage test.** Assert the command's route list (`:15-27`) resolves — every one of the 11 paths is a registered, reachable route for an authenticated user. Prevents a route rename from silently hollowing out warmup.

7. **Back/forward-navigation baseline documented** in this story file's Completion Notes, captured from a real browser (Chrome DevTools CLI):
   - Whether `sessionStorage` contains the `htmx-history-cache` key after navigating `/app` → `/app/eggs` → back (expected on htmx 2: yes)
   - Whether back navigation issues a network request (expected on htmx 2: no, restored from cache)
   - Time-to-render on back navigation
   - Whether the restored page's Alpine components and Chart.js instances re-initialize correctly, in v1 and v2
   - On v2, whether dialogs and other teleported parts appear once, not twice
   - What happens on Back while offline (expected on htmx 2: the saved snapshot)
   - **Explicit statement of what will change under htmx 4:** no saved snapshots, and a full `no-store` network request on every Back (AC 8)

8. **Hand-off to Story 6: Back will be slower.** This was an open question and is now answered from the 4.0.2 source: the Back request does **not** carry `HX-Boosted`. It therefore gets `no-store` from `SetDynamicResponseCacheHeaders` and always waits for the server. Record today's Back speed so Story 6 can decide whether that is acceptable or whether to add the official `hx-history-cache` extension, which keeps snapshots in `sessionStorage`.

### Quality Requirements

9. All new tests pass on htmx 2.0.8: `php artisan test --compact --filter=BoostedNavigationCache` plus the new service-worker and warmup tests
10. Full suite green: `php artisan test --compact`
11. `vendor/bin/pint --dirty --format agent` clean
12. **No production file modified.** Any test that requires a production change to become testable (e.g. extracting an `sw.js` function for injection) must keep that change strictly behaviour-preserving and call it out explicitly in Completion Notes.
13. Tests are written as characterization tests — they assert **what is**, not what ought to be. If current behaviour looks wrong, record it in Completion Notes; do not fix it here.

---

## Technical Notes

- **Integration Approach:** pure characterization. Every assertion documents existing behaviour so that Story 6 can distinguish "intended change" from "accidental break."
- **Existing Pattern Reference:** `tests/Feature/BoostedNavigationCacheTest.php` (header assertions via `$response->headers->get()`); Story 2's adapter unit tests (JS-side harness).
- **Testing `sw.js`:** the service worker is plain JS in `public/`, not part of the Vite graph. Prefer testing the classification helpers as pure functions. If they are not currently exported, the minimal behaviour-preserving change is to expose them for test injection — permitted under AC 12, but keep it minimal and documented.
- **Key Constraints:**
  - Characterization only — no behaviour fixes (AC 13)
  - No htmx 4 adaptation (Story 6)
  - The `Vary` append-not-replace semantic at `SetDynamicResponseCacheHeaders.php:30` is load-bearing and must be pinned (AC 1)

**Depends on:** Story 1 for the Back rows in AC 4. Otherwise runs in parallel with Stories 2-4.

---

## Definition of Done

- [x] `BoostedNavigationCacheTest` extended: boosted POST, ETag/Last-Modified removal, `Vary` append semantics
- [x] `BinaryFileResponse` / `StreamedResponse` skip path covered
- [x] All replay-outcome classification branches covered
- [x] `isHtmxFragmentRequest()` / `isAppHtmlRequest()` covered for all header combinations in AC 4
- [x] Offline-queue CSRF independence asserted (or Story 3 blocker raised)
- [x] `WarmupRoutes` 11-route resolution test added
- [x] Back/forward baseline captured in Completion Notes with the htmx 4 delta stated
- [x] Back speed recorded for Story 6's decision
- [x] `php artisan test --compact`: no new failures (only the 26 failures known from before the migration)
- [x] `vendor/bin/pint --dirty --format agent` clean

---

## Risk and Compatibility

**Primary Risk:** tests are written to assert *desired* rather than *actual* behaviour, so they pass today, fail after the bump, and get "fixed" by loosening the assertion — destroying the net's value.

**Mitigation:** AC 13 makes characterization explicit and requires suspected-wrong behaviour to be recorded rather than corrected.

**Secondary Risk:** `sw.js` proves untestable without meaningful refactoring, and the refactor itself introduces a PWA regression.

**Mitigation:** AC 12 caps the permitted change at behaviour-preserving exposure for injection, documented. If even that is too invasive, fall back to documenting the branches in Completion Notes and covering them in Story 6's manual verification — record the reduced coverage explicitly rather than skipping silently.

**Rollback:** delete the added tests. No production impact.

**Compatibility Verification:**
- [x] No HTTP contract change
- [x] No database changes
- [x] No UI changes
- [x] Performance impact nil (test-only)

---

## Scope Validation

- [x] Completable in one focused session: test extension, JS harness, warmup test, browser baseline capture
- [x] No design or architecture work required
- [x] Success criteria testable
- [x] Rollback trivial — additive tests only

---

## Completion Notes

**Back/forward-navigation baseline (htmx 2.0.8, headless Chrome, local server, seeded data, 2026-12-26):**
- `sessionStorage` history entries present: yes (`htmx-history-cache`), v1 and v2
- Network request on back navigation: none
- Time-to-render on back (median): Expenses 34-38 ms in v1 and v2; Account 38 ms in v1, 25-26 ms in v2. The same with and without the service worker.
- Alpine / Chart.js re-init on restore: the Expenses chart is drawn once. Alpine works on v2 Expenses and on the Account dialog in both. The v1 Expenses probe was inconclusive.
- Dialogs appear once, except v1 Account, where the password reset dialog is in the page twice after Back

**Expected htmx 4 delta:** no saved snapshots. Every Back is a full `no-store` request, so it takes as long as the server does.

**What it became:** Story 6 added the official history cache extension, so Back still uses saved copies: 23-35 ms, no request.

**Back while offline (htmx 2.0.8):** the saved snapshot is restored. With the snapshots cleared, the service worker shows "You are offline".

**Behaviour observed but deliberately not fixed:**
- `app:warmup-routes` sends no login, so every path redirects to `/login`
- Any boosted GET gets `private, max-age=5`, including a redirect to login. `Http\CacheHeadersTest` still expects `no-store` and fails.
- The service worker's `/app` check is a bare prefix, so `/application` would match too
- After a slow menu navigation and then Back, skeletons stay on the page (fixed in Story 6)
- If the connection drops after the server has saved, the offline queue sends the save again and creates a second record

**Production changes required for testability (if any):** none

**AC 10:** 26 tests fail, the same 26 as before the migration.
