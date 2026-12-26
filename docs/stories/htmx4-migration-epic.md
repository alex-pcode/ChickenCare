# Epic: htmx 4 Migration - Forward-Compatible Hardening then Version Bump

## Epic Goal

Migrate ChickenCare from `htmx.org@2.0.8` to htmx 4 with **zero production downtime**, by doing all forward-compatible hardening on htmx 2.0.8 first and then bumping the dependency in one small step.

## Status (26 December 2026)

**Still relevant, not started, no longer blocked.** htmx 4.0.0 came out on 28 August 2026 and is now at 4.0.2. The epic was written against `4.0.0-beta6`, before UI v2 existed. It has been checked again against the 4.0.2 source and the current code, and all seven stories are updated. See *Re-audit* below.

**There is no rush.** npm still installs 2.x by default (2.0.11), reportedly until early 2027, and 2.x is reported to stay supported.

### Waiting for your decision

| Question | Recommendation |
|---|---|
| When to start? | After v2 is the default. Story 1 can go sooner: it is small, stands alone, and fixes a Back button bug that already exists. Story 3 has to wait for Story 2's adapter. |
| Is v1 retired before Story 2? | Preferably. It removes 23 of the 65 inline bindings and up to 59 of the views to check. |
| Slower Back after the bump? | Decide in Story 6, once Story 5 has measured it. htmx 4 always asks the server again. An official extension brings the saved copies back. |

## Epic Description

### Existing System Context

- **Current Implementation:** Laravel 13 + htmx 2.0.8 + Alpine.js 3 + Blade, two interfaces (63 v2 and 59 v1 views with htmx attributes) driving htmx-powered CRUD across eggs, dashboard, expenses, feed, batches, flock, CRM, customers, sales, savings, and account
- **Current htmx Version:** `htmx.org@^2.0.8` (`package.json:20`)
- **Target htmx Version:** htmx 4 — 4.0.2 is current (18 November 2026)
- **Technology Stack:** Laravel 13, PHP 8.3, htmx 2.0.8, Alpine.js 3, Chart.js 4, Vite 7, SCSS (BEM, no Tailwind), MariaDB, Redis
- **Integration Points:**
  - `resources/js/app.js` — global htmx event wiring, skeleton loaders, 422/419 handling, Chart.js teardown, script re-execution
  - `resources/js/offline-queue.js` — PWA offline request queue hooked to htmx events
  - `resources/js/v2-refresh.js`, `v2-charts.js`, `v2-history.js` — UI v2 page refresh, charts and Back, all hooked to htmx events
  - `resources/views/v2/layouts/app.blade.php` — the v2 layout, with the same inherited attributes as v1
  - `public/sw.js` — service worker branching on `HX-Request` / `HX-Boosted` / `HX-Retarget` / `HX-Reswap`
  - `app/Traits/HandlesHtmx.php` + `Request::isHtmx()` macro (`AppServiceProvider.php:29`) — server-side htmx detection seam
  - `bootstrap/app.php:33-45` — global `ValidationException` renderable returning 422 HTML for htmx requests
  - `app/Http/Middleware/SetDynamicResponseCacheHeaders.php`, `app/Console/Commands/WarmupRoutes.php` — boosted-navigation caching
  - ~40 Feature test files asserting htmx request/response header behaviour

### Audit Findings

A full codebase audit was run against the official htmx 4 migration guide (<https://four.htmx.org/docs#migration>) before scoping this epic. **The audit substantially reduced the scope** — see *Audit Corrections* below for what changed and why.

**Not applicable — zero migration work required.** These htmx 4 breaking changes have **no** occurrences in the codebase and are explicitly out of scope:

| htmx 4 breaking change | Occurrences |
|---|---|
| `hx-disable` → `hx-ignore` rename | 0 |
| `hx-vars` → `hx-vals` rename | 0 |
| `hx-params` removed | 0 |
| `hx-prompt` removed | 0 |
| `hx-disinherit` / `hx-inherit` removed | 0 |
| `hx-request` → `hx-config` | 0 |
| `hx-history` removed | 0 |
| `hx-ext` removed / extension loading changed | 0 (no extensions loaded) |
| `htmx.addClass` / `removeClass` / `toggleClass` removed | 0 |
| `htmx.closest` / `remove` / `off` / `location` removed | 0 |
| `htmx.defineExtension` / `logAll` / `logger` removed | 0 |
| `hx-trigger` `queue:` modifier removed | 0 |
| `htmx:validation:*` events removed | 0 |
| `sse-*` / `ws-*` attributes removed (4.0.2) | 0 |
| `htmx:xhr:*` events removed | 0 |

That eliminates most of the official checklist. The remaining work is concentrated and enumerated below.

**Applicable — in scope:**

| # | Breaking change | Blast radius | Failure mode | Story |
|---|---|---|---|---|
| 1 | **`hx-headers` CSRF inheritance on `<body>`** | line 45 of both `app` layouts — it feeds **nearly every delete in the app** | **419 on deletes** | 3 |
| 2 | **`HX-Target` request header → `tagName#id`** | 6 comparisons: `DashboardController`, `CrmController` (3), `EggsV2Controller`, v2 `backfill-modal` | **Silent** — full page returned into a partial target | 1 |
| 3 | Event renames + `htmx:error` consolidation | 14 JS listeners in 5 files, 4 in Blade scripts, 65 inline bindings in 28 views | Silent — listeners never fire; skeletons stick forever | 2, 6 |
| 4 | Event details move to `detail.ctx` (`xhr`, `successful`, `requestConfig`, `shouldSwap` gone) | about 80 lines in 25 views and 3 scripts | `TypeError`, or saves that never show as saved | 2 |
| 5 | 4xx/5xx now swap by default | `app.js:765-769` workaround premise inverts, and ten v2 views have their own 422 handling | Behavioural — 500 error page injected into partial targets | 7 |
| 6 | `hx-boost` inheritance on `<body>` | line 44 of both `app` layouts | Graceful degradation — every link becomes a full page load | 6 |
| 7 | `hx-indicator` and `hx-sync` inheritance | v1 and v2 Expenses, v2 Feed; both batches tables | Cosmetic — spinner stops showing; quick sorting can queue up | 3, 4 |
| 8 | History snapshots (`sessionStorage`) removed | **Ten endpoints answer Back with a fragment**; `sw.js`, `SetDynamicResponseCacheHeaders`, `v2-history.js` | **Back replaces the whole page with a bare table**, and is slower | 1, 5, 6 |
| 9 | `htmx.config.globalViewTransitions` → `transitions` | `app.js:17` | Silent — view transitions stop applying | 2, 6 |
| 10 | Default timeout `0` → `60000ms` | Global | Behavioural — long requests abort at 60s | 6, 7 |
| 11 | OOB swap order inverted | 2 `hx-swap-oob` sites + 3 cross-tab `HX-Trigger` flows | Behavioural — refresh races | 6 |
| 12 | `hx-delete` no longer includes enclosing form data | All `hx-delete` sites | Silent — delete requests lose form payload | 6 |
| 13 | `hx-disabled-elt` → `hx-disable` | 6 sites in Eggs v2 and Dashboard v2 | Silent — double submits possible | 6 |
| 14 | `scroll:#id:top` → `scroll:top scrollTarget:#id` | 2 sites (`flock/partials/event-actions`, v1 and v2) | Cosmetic — page doesn't scroll to the form | 6 |

### Re-audit, 26 December 2026

Done against the htmx 4.0.2 source, its official upgrade checker, and the code with UI v2. Read from the code, not yet tested in a browser. Where it differs from the July audit, this section and the stories are right.

1. **The Back button was missing from the epic.** On Back, htmx 4 requests the page again with `HX-Request` but without `HX-Boosted`, and ten endpoints answer that with a fragment. It already happens on 2.0.8 when the saved copy is gone. Now in Story 1.
2. **The event shape matters more than the names.** July counted three `detail.xhr` reads. UI v2 reads the old fields inline in most of its pages. Story 2 is rewritten around this.
3. **Two code samples would have failed on htmx 4.** Story 2's `statusOf()` read `detail.response`, and Story 3's CSRF listener wrote to `detail.headers`. Neither exists in htmx 4. Both are corrected.
4. **The CSRF token must not be cached.** The meta tag Story 3 wanted to add is already in every layout, and the offline queue updates it.
5. **htmx 2.0.8 keeps history in `sessionStorage`**, not `localStorage`, so Story 5's check would have looked in the wrong place.
6. **`htmx:after:settle` no longer says which request it belongs to**, so `afterSettle` maps to `htmx:after:swap`.
7. **Two questions are answered:** Back does not send `HX-Boosted`, and Alpine accepts the new event names.
8. **The upgrade checker isn't enough.** It gave 59 findings, about half of them false alarms, and misses items 1 and 2 entirely.

### Audit Corrections (July 2026)

Three findings from the initial pass were wrong and are corrected here. They are recorded rather than quietly fixed because they changed the epic's shape.

1. **Implicit inheritance is *not* widespread.** The initial pass counted 245 inheritable `hx-*` attributes across 56 views and assumed a large share were inherited from containers. Verification against `batches/partials/batches-table.blade.php`, `expenses/partials/records-table.blade.php`, `savings/partials/custom-period.blade.php`, and `crm/partials/tab-reports-overview.blade.php` showed **every requesting element already declares its own `hx-target` and `hx-swap`** — the codebase was written in a repeat-per-element style. A targeted grep for the attributes most likely to be inherited (`hx-headers`, `hx-confirm`, `hx-indicator`, `hx-boost`, `hx-sync`) returned 15 occurrences application-wide, of which exactly **three** are genuine inheritance: `layouts/app.blade.php:44` (`hx-boost`), `layouts/app.blade.php:45` (`hx-headers`), `expenses/index.blade.php:92` (`hx-indicator`).
   - **Consequence:** five feature-area de-inheritance sweep stories collapsed into one verification story (Story 4) plus two targeted fixes (Stories 3 and 6).
2. **The CSRF finding was under-ranked.** `layouts/app.blade.php:45` was initially filed as a footnote to `hx-boost`. It is in fact the highest-severity item in the epic — it is the mechanism by which every bare-button `hx-delete` in the app authenticates. It is now Story 3, sequenced in Phase A.
3. **`evt.detail.xhr` occurs 3 times, not 10.** The inflated figure came from a combined-pattern grep whose matches were misattributed. Authoritative sites: `app.js:759`, `app.js:788`, `offline-queue.js:924`, plus `extractErrors()` at `app.js:304-313` which depends on the XHR API without reading `detail.xhr`.

A fourth correction refines rather than reverses a finding: **the CSRF break is scoped to deletes, not all writes.** Forms carrying `@csrf` still serialize `_token` in the request body, so `hx-post` / `hx-put` / `hx-patch` survive. Bare-button `hx-delete` sites have no form and no `_token`, and htmx 4 additionally stops auto-including enclosing form data on `hx-delete` — so both bare and form-enclosed deletes fail. See Story 3 for the per-shape table.

### Enhancement Details

**Migration strategy — three resolved decisions (see *Resolved Decisions*):**

1. **Timing: prep on htmx 2.0.8, then bump.** Stories 1-5 are forward-compatible — they work correctly under htmx 2.0.8 **and** htmx 4 — and ship to production on their own. Stories 6-7 follow. The wait for GA is over.
2. **Compatibility: clean break, no `htmx-2-compat` shim.** No compatibility extension and no `implicitInheritance` revert, so no htmx-2 semantics linger and there is no debt story to remove a shim later.
3. **Slicing: by feature area.** Preserved where it still adds value — Story 4's verification is organized into six area checklists, each with its own regression-test target, so it reviews area by area exactly as a five-story split would have.

**The key technical insight — de-inherit rather than annotate.**

The naive migration for inheritance is to add htmx 4's `:inherited` modifier. That syntax **does not work in htmx 2.0.8**, so it cannot ship before the bump.

Instead, inheritance is *eliminated*: attributes move onto the elements that issue requests (Story 3's `hx-indicator`), or are replaced by a position-independent mechanism (Story 3 attaches CSRF via the `configRequest` event instead of an inherited attribute). An attribute declared on its own element behaves identically in both versions, making this work version-agnostic and shippable today.

`hx-boost` on the layout body is the sole exception — boosting every link individually is impractical, so it is annotated with `:inherited` in Story 6 at bump time.

**Success Criteria:**

- Every `upgrade-check` finding is fixed or explained
- Back shows a full page everywhere, online and offline
- No `hx-*` attribute relies on implicit inheritance except `hx-boost` on the two layout bodies — enforced permanently by a guard test (Story 4)
- No script or view reads htmx 2's event details outside the adapter
- No `'htmx:'` event-name literal outside `resources/js/htmx-adapter.js`
- CSRF reaches every htmx request independent of DOM position
- `HX-Target` comparisons accept both `id` and `tagName#id`
- No new test failures after each story. The suite had 27 known failures on 26 December 2026.
- Boosted navigation, PWA offline queue, and service worker caching verified working post-bump

---

## Stories

### Phase A — Forward-Compatible Hardening (ships on htmx 2.0.8, no beta exposure)

| # | Story | Why | Depends on |
|---|---|---|---|
| **1** | **Request Contract Hardening** | `HX-Target` comparisons and the Back button. Silent, server-side, and the Back bug exists today. | — |
| **2** | **htmx Event & Transport Adapter Layer** | Moves every read of htmx event details behind one module, so Story 6 only renames events. Now the largest Phase A story. | — |
| **3** | **Eliminate CSRF Header Inheritance** | Highest severity in the epic — without it, htmx 4 breaks every delete in the app. Also fixes the three inherited `hx-indicator`s. | 2 |
| **4** | **Inheritance Verification Sweep & Regression Guard** | Proves exhaustively what the audit sampled, and leaves a guard test so the property holds permanently. | 3 |
| **5** | **Boosted Navigation & PWA Caching Regression Net** | htmx 4 removes history snapshots; this pins today's behaviour so the change is a red test, not a user report. | 1 (Back rows only) |

*Full stories:*
- `docs/stories/htmx4-story-1-htmx-target-header-contract.md`
- `docs/stories/htmx4-story-2-event-transport-adapter.md`
- `docs/stories/htmx4-story-3-csrf-inheritance-elimination.md`
- `docs/stories/htmx4-story-4-inheritance-verification-sweep.md`
- `docs/stories/htmx4-story-5-pwa-caching-regression-net.md`

### Phase B — Version Bump (htmx 4.0 is out; waits for Phase A)

| # | Story | Why | Depends on |
|---|---|---|---|
| **6** | **Version Bump & Config Migration** | The bump itself: event map flip, inline renames, `hx-disabled-elt`, `hx-boost:inherited`, and Back/OOB/timeout/`hx-delete` verification. Kept near-zero-behaviour-delta so it reverts cleanly. | 1-5 |
| **7** | **Error-Swap Semantics & Timeout Hardening** | The only story requiring design judgement — htmx 4 swaps 4xx/5xx by default, inverting the app's 422 workaround and v2's handling on top of it. Isolated so Story 6 stays a pure bump. | 6 |

*Full stories:*
- `docs/stories/htmx4-story-6-version-bump-config-migration.md`
- `docs/stories/htmx4-story-7-error-swap-semantics.md`

### Dependency Graph

```
Story 1 ──> Story 5 ────────────┐
                                ├──> Story 6 ──> Story 7
Story 2 ──> Story 3 ──> Story 4 ┘
```

---

## Compatibility Requirements

- [ ] Stories 1-5 introduce **no** behavioural change under htmx 2.0.8 — each is independently deployable
- [ ] No database schema changes at any point
- [ ] No new runtime dependency until Story 6 (version bump only — no compat extension, no new packages)
- [ ] Server-side htmx contract preserved: `HX-Request` detection and the `HX-Trigger` / `HX-Redirect` response headers are unchanged in htmx 4 and must not be touched. Story 1 only *widens* what `HX-Target` accepts.
- [ ] PWA / service worker / offline queue behaviour preserved; Story 5 provides the regression net
- [ ] SCSS and visual design untouched by this epic

## Risk Mitigation

### Primary Risk

**The code moves while the epic waits.** UI v2 is still changing, and the July audit was out of date within months. New v2 code can add old-style event reads or inherited attributes at any time.

**Mitigation:** the guards in Stories 2 and 4 fail when that happens, and Story 6 searches again before renaming. The Phase A / Phase B split keeps the bump thin and revertable. If the bump is postponed, Phase A still delivers standalone value: Back always shows a full page, CSRF no longer depends on DOM position, htmx event wiring lives behind one adapter, header comparisons are format-agnostic, an inheritance guard test exists, and PWA coverage is materially stronger.

### Secondary Risks

1. **CSRF regression (Story 3).** Getting the `configRequest` listener wrong — particularly replacing the headers object wholesale — would destroy the two app-set `HX-Target` overrides and silently break CRM reports. *Mitigation:* Story 3 AC 6 states the assign-don't-replace constraint; AC 14 tests it directly.
2. **`hx-boost:inherited` silently failing (Story 6).** Every link degrades to a full page load — functional, so tests still pass, but a significant UX regression. *Mitigation:* Story 6 AC 28 requires boosted-navigation verification across all 11 warmed routes.
3. **`htmx:error` consolidation (Story 6).** Four events merge into one; a naive mapping makes `offline-queue.js` enqueue requests that actually reached the server, causing duplicate writes on replay. *Mitigation:* Story 6 AC 5 requires kind discrimination plus a false-trigger test.
4. **Error-swap inversion (Story 7).** htmx 4 injecting a 500 error page into a partial target is user-visible and ugly. *Mitigation:* isolated into its own story with per-status-class tests and a forced-500 browser test.
5. **Back on v2 pages (Story 6).** htmx 4 loads the page again instead of restoring a copy, which could be slower or leave duplicate dialogs. *Mitigation:* Story 5 records today's behaviour; Story 6 AC 20 and 32 compare against it.
6. **Later htmx 4 releases.** 4.0.1 and 4.0.2 both changed behaviour in small ways. *Mitigation:* Story 6 starts with the changelog.

### Rollback Plan

- **Stories 1-5:** each is an independent git revert with no dependency, schema, or asset-contract change. Story 4 is additive tests only. Stories 2 and 3 require `pnpm run build` after revert.
- **Story 6:** revert the commit: `package.json`, `pnpm-lock.yaml`, the event map, the config key, and the attribute and binding renames. Because Phase A is version-agnostic, this returns to a fully working state **without** unwinding Stories 1-5.
- **Story 7:** restore the `app.js` force-swap block and remove the `noSwap` / `hx-status` policy. Independent of Story 6 — the app stays on htmx 4 with htmx-2-equivalent error behaviour.
- No database migrations to roll back at any point.

## Definition of Done

- [ ] All seven stories completed with acceptance criteria met
- [ ] Every `upgrade-check` finding fixed or explained
- [ ] `HtmxInheritanceGuardTest` passing with `hx-boost:inherited` on the layouts as the only allowlist entries
- [ ] No new test failures (`php artisan test --compact`) after each Phase A story and after Story 6
- [ ] Every change has programmatic test coverage per project rule — no verification-script-only validation
- [ ] Per-feature-area browser verification (Chrome DevTools CLI, light + dark): create, edit, delete, modal, paginated/sorted table
- [ ] PWA verified post-bump: offline queue, service worker caching, boosted navigation, back/forward navigation
- [ ] `docs/architecture/frontend-architecture.md`, `docs/architecture/error-handling-strategy.md`, `docs/architecture/security-and-performance.md` updated — all three document htmx 2 event names
- [ ] `DEPLOY.md` updated with the htmx 4 asset-rebuild note
- [ ] `vendor/bin/pint --dirty --format agent` clean for every PHP change
- [ ] `laravel-best-practices` skill applied to all PHP changes

## Technical Notes

### `HX-Target` Format Change (Story 1)

| htmx version | Header value for `<div id="dashboard-activity">` |
|---|---|
| 2.0.8 | `dashboard-activity` |
| 4.x | `div#dashboard-activity` |

Normalize by comparing the segment after the last `#`, falling back to the whole value when no `#` is present. Do **not** use `str_contains()` / `str_ends_with()` — both false-positive on `div#foobar` when matching `foo`.

Note that `crm/partials/tab-reports-overview.blade.php:12` and `tab-reports-customer.blade.php:6` set `HX-Target` **manually** via `hx-headers` (a workaround for `hx-target="this"`). htmx does not rewrite app-set headers, so these stay in the bare-id format and are correct in both versions.

### Event Name Mapping (Stories 2 and 6)

| Logical name | htmx 2.0.8 | htmx 4 |
|---|---|---|
| `beforeRequest` | `htmx:beforeRequest` | `htmx:before:request` |
| `afterRequest` | `htmx:afterRequest` | `htmx:after:request` |
| `beforeSwap` | `htmx:beforeSwap` | `htmx:before:swap` |
| `afterSwap` | `htmx:afterSwap` | `htmx:after:swap` |
| `afterSettle` | `htmx:afterSettle` | `htmx:after:swap` (`htmx:after:settle` lacks the request) |
| `configRequest` | `htmx:configRequest` | `htmx:config:request` |
| `responseError` | `htmx:responseError` | `htmx:response:error` |
| `sendError` / `swapError` / `targetError` / `timeout` | four separate events | `htmx:error` (consolidated) |
| `load` | `htmx:load` | `htmx:after:process` |
| `pushedIntoHistory` | `htmx:pushedIntoHistory` | `htmx:after:history:push` |
| `historyRestore`, `beforeHistorySave` | two events | not needed |

Inline bindings use kebab-case: `hx-on::after-request` → `hx-on::after:request`. Checked against the 4.0.2 source. Story 2 has the matching table for event details.

### Config Key Renames (Story 6)

| htmx 2.0.8 | htmx 4 | Set in this app? |
|---|---|---|
| `globalViewTransitions` | `transitions` | yes — `app.js:17` |
| `defaultSwapStyle` | `defaultSwap` | no |
| `historyEnabled` | `history` | no |
| `timeout` | `defaultTimeout` | no (htmx 4 defaults to 60s — Story 6 AC 14 decides explicitly) |

### htmx 4 Features Explicitly Out of Scope

This epic reaches **parity** on htmx 4, nothing more. Deliberately excluded, to be proposed as separate epics if wanted: `hx-action` + `hx-method` progressive enhancement, `hx-config`, `hx-validate`, the new `innerMorph` / `outerMorph` / `textContent` / `delete` swap styles, the `<hx-partial>` multi-target tag, View Transitions API support, and the bundled core extensions.

`hx-status:XXX` is the one exception — it is in scope for Story 7 because it is htmx 4's sanctioned mechanism for the per-status swap policy that story must implement.

## Dependencies

### External Dependencies

- **htmx 4.0 GA release** — met on 28 August 2026
- The `upgrade-check` tool — a Story 6 aid. It needs Python; see Story 6 AC 3 for the command on this machine.
- No new packages: no compat extension, no new build tooling

### Internal Dependencies

- `app/Traits/HandlesHtmx.php` + `AppServiceProvider::boot()` — extended in Story 1
- `resources/js/htmx-adapter.js` — created in Story 2, consumed by Stories 3 and 6
- `resources/js/app.js`, `resources/js/offline-queue.js` — refactored in Story 2
- `resources/views/layouts/app.blade.php` and `resources/views/v2/layouts/app.blade.php` — Story 3 (`hx-headers`), Story 6 (`hx-boost`)
- `docs/stories/ui-v2-redesign-epic.md` — v2 becoming the default, and v1's retirement, decide how much of this epic is needed
- `public/sw.js`, `SetDynamicResponseCacheHeaders`, `WarmupRoutes` — characterized in Story 5
- `bootstrap/app.php:33-45` — the global 422 renderable, central to Story 7
- The existing Feature test suite — the regression net for every story

## Resolved Decisions

1. **Timing — prep on htmx 2.0.8, bump at 4.0 GA.** *GA was reached on 28 August 2026, so only Phase A now stands before the bump.* When this was decided, htmx 4 was at `4.0.0-beta6`. *Rejected:* migrating onto beta6 immediately (ships a beta major to production, invites rework as the beta churns); spike-first (the audit already produced the findings a spike would have).
2. **Compatibility — clean break, no shim.** No `htmx-2-compat` extension, no `implicitInheritance` revert. *Rejected:* shim-first (leaves a debt story and masks exactly the inheritance and error-swap changes this epic needs to surface); config-reverts-only (splits the difference without removing the debt).
3. **Slicing — by feature area.** Preserved as Story 4's area checklists, each with its own regression-test target. *Rejected:* by-change-type (each story would touch all 56 views); one-big-sweep (unreviewable diff). *Amended by the audit:* five separate sweep stories collapsed into one, because verification found almost nothing to sweep — see *Audit Corrections*.
4. **De-inherit rather than annotate.** Inheritance is eliminated by moving attributes onto their requesting elements or replacing them with a position-independent mechanism, not by adding `:inherited` — which htmx 2.0.8 does not understand and therefore cannot ship in Phase A. Sole exception: `hx-boost`, annotated in Story 6.
5. **htmx 4 features out of scope.** Parity only, so Story 6 stays a thin revertable bump. `hx-status` is the single exception, required by Story 7's swap policy.
6. **CSRF via `configRequest`, not `hx-headers:inherited`.** htmx's own migration guide directs removed-attribute use cases to this event, it is version-agnostic, and it is strictly more robust than any inheritance-based approach. *Rejected:* `hx-headers:inherited` (v4-only, unshippable in Phase A); relying on `@csrf` body tokens alone (bare-button `hx-delete` sites have no form, and htmx 4 stops auto-including form data on `hx-delete`).

---

## Audit Provenance

- **Migration guide:** <https://four.htmx.org/docs#migration> (htmx `4.0.0-beta6`, retrieved 2026-07-27)
- **Codebase audit date:** 2026-07-27, branch `ui-ux-and-features`
- **Method:** every breaking change, rename, removal, and config change in the official guide grepped against the codebase; findings then verified by file read. Counts and file/line references in the tables above are from that pass, including the three corrections in *Audit Corrections*.
- **Current version confirmed:** `package.json:20` → `"htmx.org": "^2.0.8"`
- **Re-audit:** 2026-12-26, branch `ui-ux-and-features` at `63efac9` plus uncommitted v2 work
  - htmx 4 details read from the `htmx.org@4.0.2` package source, the [migration guide](https://four.htmx.org/migration-guide-htmx-4) and the [changelog](https://raw.githubusercontent.com/bigskysoftware/htmx/four/CHANGELOG.md)
  - `upgrade-check` run on `resources/`: 59 findings in 28 of 400 files
  - Counts by search, call sites by file read. Nothing was tested in a browser.
  - The npm plan and 2.x support come from secondary reports of the [4.0.0 announcement](https://four.htmx.org/announcements/2026-08-28-htmx-4.0.0-is-released), not checked word for word
