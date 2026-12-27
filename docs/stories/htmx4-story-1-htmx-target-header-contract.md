# Story: htmx 4 Migration - Request Contract Hardening (`HX-Target` and Back)

**Epic:** `docs/stories/htmx4-migration-epic.md` — Story 1 of 7 (Phase A)
**Status:** Done, 26 December 2026 (commit `d0659bb`)
**Ships on:** htmx 2.0.8 (forward-compatible — no dependency change)

## User Story

As a developer,
I want the server to read htmx requests the same way in both versions, and to answer a Back request with a full page,
So that the htmx 4 upgrade cannot silently break partial rendering or the Back button.

---

## Why This Story Is First

htmx 4 changes the `HX-Target` **request** header format:

| htmx version | Header value sent for `<div id="dashboard-activity">` |
|---|---|
| 2.0.8 | `dashboard-activity` |
| 4.x | `div#dashboard-activity` |

Three controllers and one view compare this header with `===` against a bare id. Under htmx 4 those comparisons all evaluate `false`, so the controller falls through to `return view('dashboard.index', ...)` — a **full page of HTML swapped into a partial target**.

This is the only finding in the epic whose failure mode is **silent and server-side**: no JavaScript console error, no exception, no failing test (the existing tests send the *old* format, so they keep passing). It surfaces only as a visually broken page in production.

It is also a small story. Doing it first buys real confidence cheaply.

### The Back button (added 2026-12-26)

htmx 4 keeps no copy of the previous page. On Back it requests the page again and swaps the answer into `<body>`. That request carries `HX-Request: true` and `HX-History-Restore-Request: true`, but **not** `HX-Boosted`.

Ten endpoints answer an htmx request with a fragment, so on htmx 4 pressing Back can replace the **whole page** with a bare table. For seven of them it happens whenever Back leads to that page.

The bug exists today too: htmx 2.0.8 sends the same headers when its page cache has no copy. It is rare now and would be routine on htmx 4, so the fix is worth shipping early. `EggsV2Controller.php:31` already checks for it.

---

## Story Context

**Existing System Integration:**
- Trait: `app/Traits/HandlesHtmx.php` — currently exposes `isHtmx()`, `htmxRedirect()`, `htmxTrigger()`
- Provider: `app/Providers/AppServiceProvider.php:29-31` — registers the `Request::isHtmx()` macro
- Controllers: `DashboardController`, `CrmController`, `EggsV2Controller`, and the ten listed under *Endpoints that answer Back with a fragment*
- Service worker: `public/sw.js:113` (`isHtmxFragmentRequest`)
- Technology: Laravel 13, PHP 8.3, htmx 2.0.8
- Follows pattern: the existing `HandlesHtmx` trait + parallel `Request` macro is already the established seam for htmx request inspection — this story extends it rather than introducing a new abstraction
- Touch points: dashboard recent-activity partial refresh, CRM tab switching, CRM customers table refresh, CRM reports view switching

**`HX-Target` call sites requiring change (verified by file read, 2026-12-26):**

| File | Line | Current code | Target id |
|---|---|---|---|
| `app/Http/Controllers/DashboardController.php` | 21 | `$request->header('HX-Target') === 'dashboard-activity'` | `dashboard-activity` |
| `app/Http/Controllers/CrmController.php` | 28-30 | `$target = $request->header('HX-Target');` then `$target === 'crm-customers-table'` | `crm-customers-table` |
| `app/Http/Controllers/CrmController.php` | 34 | `$target === 'crm-tab-content'` | `crm-tab-content` |
| `app/Http/Controllers/CrmController.php` | 46 | `$request->header('HX-Target') === 'crm-reports-content'` | `crm-reports-content` |
| `app/Http/Controllers/EggsV2Controller.php` | 31 | `$request->header('HX-Target') === 'eggs-v2'` | `eggs-v2` |
| `resources/views/v2/eggs/partials/backfill-modal.blade.php` | 5 | `request()->header('HX-Target') === 'backfill-modal'` | `backfill-modal` |

**Endpoints that answer Back with a fragment (verified by file read, 2026-12-26):**

| Controller | Line | Condition today |
|---|---|---|
| `AccountController::index` | 39 | htmx and not boosted |
| `CustomerController::index` | 34 | htmx and not boosted |
| `ExpenseController::index` | 47 | htmx and not boosted |
| `FeedInventoryController::index` | 36 | htmx and not boosted |
| `FlockBatchController::index` | 38 | htmx and not boosted |
| `SalesReportController::index` | 22 | htmx and not boosted |
| `SavingsController::index` | 27 | htmx and not boosted |
| `SaleController::index` | 24 | htmx and `page` in the address |
| `EggEntryController::index` | 34 | htmx and `page` in the address |
| `ViabilityController::index` | 31 | htmx and calculator values in the address |

**Test files sending the old header format (verified by grep, 2026-07-27):**

| File | Lines |
|---|---|
| `tests/Feature/DashboardControllerTest.php` | 106-107, 192-193 |
| `tests/Feature/DashboardPerformanceTest.php` | 102-103 |
| `tests/Feature/CrmPageTest.php` | 77 |
| `tests/Feature/DeferredFeatureTranslationTest.php` | 82-83, 97-98 |
| `tests/Feature/EggsV2Test.php` | 272-276 (also covers Back) |
| `tests/Feature/UiV2AccountAuthTest.php` | 113, 122 |
| `tests/Feature/UiV2CrmTest.php` | 64, 79, 93, 144 |

**App-set `HX-Target` overrides (discovered during audit — must keep working):**

Two views set the `HX-Target` header **manually** via `hx-headers`, as a workaround for `hx-target="this"`:

| File | Line | Value |
|---|---|---|
| `resources/views/crm/partials/tab-reports-overview.blade.php` | 12 | `hx-headers='{"HX-Target": "crm-reports-content"}'` |
| `resources/views/crm/partials/tab-reports-customer.blade.php` | 6 | `hx-headers='{"HX-Target": "crm-reports-content"}'` |

These are app-controlled and use the bare-id format, so they keep matching after this story — the helper widens acceptance rather than narrowing it. They must **not** be changed to the `tagName#id` format: htmx does not rewrite app-set headers, so the bare id is correct in both htmx versions. Story 3 must also avoid clobbering them when it adds a CSRF header listener.

**Change Scope (Story 1 only):**
- Add a format-agnostic `HX-Target` comparison helper to `HandlesHtmx`
- Register the matching `Request` macro
- Migrate the six `HX-Target` call sites above
- Return the full page for a Back request from all ten endpoints, and let the service worker treat it as a page
- Add test coverage for **both** header formats at every migrated call site

**Out of Scope (handled elsewhere in the epic):**
- JavaScript event names and event details (Story 2)
- Attribute de-inheritance (Stories 3-4)
- Any change to `HX-Request`, `HX-Boosted`, or the `HX-Trigger` / `HX-Redirect` **response** headers — these are unchanged in htmx 4 and must not be touched
- The `htmx.org` version bump (Story 6)

---

## Acceptance Criteria

### Functional Requirements

1. **Trait helper.** `app/Traits/HandlesHtmx.php` gains:
   ```php
   /**
    * Determine whether the htmx request targets the element with the given id.
    *
    * htmx 2 sends the bare id ("dashboard-activity"); htmx 4 sends "tagName#id"
    * ("div#dashboard-activity"). Both formats resolve to the same id here.
    */
   public function htmxTargetIs(Request $request, string $id): bool
   ```
   - Returns `true` when the `HX-Target` header is exactly `$id` (htmx 2 format)
   - Returns `true` when the header is `{anyTagName}#{$id}` (htmx 4 format)
   - Returns `false` when the header is absent, empty, or names a different id
   - Comparison is case-sensitive on the id (HTML ids are case-sensitive)

2. **Request macro.** `AppServiceProvider::boot()` registers `Request::htmxTargetIs(string $id): bool` immediately after the existing `isHtmx()` macro, delegating to the same normalization logic as the trait. Both entry points must agree — a single shared implementation, not two copies.

3. **Call site migration.** All six call sites use the helper. The view uses the `Request` macro. `EggsV2Controller` keeps its Back check:
   ```php
   // DashboardController.php:21
   if ($this->isHtmx($request) && $this->htmxTargetIs($request, 'dashboard-activity')) {
   ```
   ```php
   // CrmController.php:27-36 — the local $target variable is removed
   if ($this->isHtmx($request)) {
       if ($this->htmxTargetIs($request, 'crm-customers-table')) {
           return view('crm.partials.customers-table', $data);
       }

       if ($this->htmxTargetIs($request, 'crm-tab-content')) {
           return view("crm.partials.tab-{$tab}", $data);
       }
   }
   ```
   ```php
   // CrmController.php:46
   if ($this->isHtmx($request) && $this->htmxTargetIs($request, 'crm-reports-content')) {
   ```

4. **No behavioural change under htmx 2.0.8.** Every existing test passes without modification to its assertions. Where tests are extended, the htmx-2-format case must remain covered — this story *widens* what the server accepts, it never narrows it.

### Edge Case Requirements

The helper must handle these inputs correctly:

| `HX-Target` header | `htmxTargetIs($r, 'foo')` | Rationale |
|---|---|---|
| `foo` | `true` | htmx 2 format |
| `div#foo` | `true` | htmx 4 format |
| `section#foo` | `true` | htmx 4, any tag name |
| `#foo` | `true` | htmx 4 edge case, no tag name |
| `foobar` | `false` | different id, must not prefix-match |
| `div#foobar` | `false` | different id, must not prefix-match |
| `div#bar` | `false` | different id |
| `Foo` / `div#Foo` | `false` | ids are case-sensitive |
| *(header absent)* | `false` | non-htmx or untargeted request |
| `` (empty string) | `false` | defensive |
| `this` | `false` | htmx's literal `this` keyword is not an id — must not match |

**Implementation guidance:** take the substring after the **last** `#` when one is present, otherwise the whole value, then compare to `$id`. Do not use `str_contains()` or `str_ends_with()` — both would false-positive on `div#foobar` when looking for `foo`.

### Integration Requirements

5. Existing dashboard partial-refresh behaviour is unchanged: an htmx request with `HX-Target: dashboard-activity` still returns `dashboard.partials.recent-activity`
6. Existing CRM tab-switching behaviour is unchanged for all three CRM targets
7. `isHtmx()`, `htmxRedirect()`, `htmxTrigger()` are untouched
8. No change to any `id` attribute htmx reads. The only view touched is `v2/eggs/partials/backfill-modal.blade.php`.

### Quality Requirements

9. **Test coverage — trait/macro unit level.** New test covering every row of the edge-case table above, including the `this` keyword and the `div#foobar` prefix-match trap
10. **Test coverage — feature level, both formats.** For each of the six call sites, a test asserting the correct partial is returned for **both** `dashboard-activity` and `div#dashboard-activity` style headers:
    - `DashboardControllerTest` — dashboard activity partial, both formats
    - `CrmPageTest` — `crm-customers-table` and `crm-tab-content`, both formats
    - A CRM reports test — `crm-reports-content`, both formats, covering the overview/customer branch split at `CrmController.php:47-51`
    - `EggsV2Test` — `eggs-v2`, both formats
    - `UiV2AccountAuthTest` — `backfill-modal`, both formats
11. **Regression run.** `php artisan test --compact --filter=Dashboard` and `php artisan test --compact --filter=Crm` green, plus `DeferredFeatureTranslationTest` and `DashboardPerformanceTest`
12. `vendor/bin/pint --dirty --format agent` clean
13. PHPDoc block on the new trait methods per project PHP conventions; explicit return type declarations and parameter type hints throughout

### Back Button Requirements

14. **Helper.** `HandlesHtmx` gains `isHistoryRestore(Request $request): bool`, true when `HX-History-Restore-Request` is present, with a matching `Request` macro.
15. **All ten endpoints** return their full page when it is true. Add only this condition. Don't add a missing `HX-Boosted` check to Sales, Eggs or Viability, since that would change behaviour.
16. **Service worker.** `isHtmxFragmentRequest()` returns false and `isAppHtmlRequest()` returns true for a Back request to an `/app` address.
    - Without this, going Back while offline on htmx 4 puts the small "offline" fragment into `<body>` instead of the saved page
    - Bump `SW_VERSION` so browsers pick up the change
17. **Tests.** For each of the ten endpoints: a request with `HX-Request` and `HX-History-Restore-Request` gets a full page, and the same request without the second header still gets the fragment. Cover v1 and v2, since both use these controllers.
18. **Browser check on 2.0.8.** Clear `htmx-history-cache` from `sessionStorage`, press Back to a sorted Expenses list, and confirm the full page returns.

---

## Technical Notes

- **Integration Approach:** extends the existing `HandlesHtmx` trait, which is already the project's htmx request-inspection seam. The parallel `Request` macro mirrors the existing `isHtmx()` pairing so both calling styles stay available and consistent.
- **Existing Pattern Reference:** `app/Traits/HandlesHtmx.php` (trait shape, `Illuminate\Http\Request` import) and `app/Providers/AppServiceProvider.php:29-31` (macro registration style).
- **Single source of truth:** the trait method and the macro must share one normalization implementation. A private static helper or a small dedicated support class is fine; two divergent copies are not.
- **Key Constraints:**
  - Must work identically under htmx 2.0.8 (shipping now) and htmx 4 (Story 6) — this is the whole point of the story
  - Do not add the `htmx-2-compat` shim or any config revert (epic Resolved Decision 2)
  - Do not touch `HX-Request` / `HX-Boosted` detection or the `HX-Trigger` / `HX-Redirect` response headers — unchanged in htmx 4
  - `CrmController` currently reads the header once into `$target` for two comparisons; the helper reads it per call. This is a header-array lookup, not I/O — the clarity is worth it and there is no measurable cost.

---

## Definition of Done

- [x] `htmxTargetIs()` added to `HandlesHtmx` with PHPDoc and explicit types
- [x] `Request::htmxTargetIs()` macro registered in `AppServiceProvider`, sharing one implementation with the trait
- [x] All six call sites migrated (`DashboardController:21`, `CrmController:28-36`, `CrmController:46`, `EggsV2Controller:31`, `backfill-modal:5`)
- [x] All ten endpoints return a full page on Back, with tests
- [x] Service worker treats a Back request as a page; `SW_VERSION` bumped
- [x] Edge-case table fully covered by tests, including `div#foobar` prefix-match and `this` keyword
- [x] Both header formats tested at every call site
- [x] `--filter=Dashboard` and `--filter=Crm` green; `DeferredFeatureTranslationTest` and `DashboardPerformanceTest` green
- [x] `vendor/bin/pint --dirty --format agent` clean
- [x] No Blade view modified except `backfill-modal`
- [x] `laravel-best-practices` skill applied

---

## Risk and Compatibility

**Primary Risk:** the normalization logic prefix-matches and a request for `crm-tab-content` is served the wrong partial.

**Mitigation:** the edge-case table explicitly requires `div#foobar` → `false` when looking for `foo`, and forbids `str_contains()` / `str_ends_with()`. Split on the last `#` and compare the id exactly.

**Rollback:** single-commit git revert. No schema or dependency change. `SW_VERSION` must be bumped again, not reverted, so browsers replace the worker. Reverting restores the `===` comparisons and the app continues working on htmx 2.0.8.

**Compatibility Verification:**
- [x] No breaking change to any HTTP contract — the server accepts strictly more than before
- [x] No database changes
- [x] No UI changes
- [x] Performance impact nil (one extra header-array read and a string split per htmx request)

---

## Scope Validation

- [x] Completable in one focused development session: two helpers, six `HX-Target` call sites, ten one-condition changes, two service worker functions
- [x] Integration approach is straightforward — extends an existing seam
- [x] Follows existing patterns exactly (`HandlesHtmx` trait + parallel `Request` macro)
- [x] No design or architecture work required
- [x] Requirements unambiguous — exact files, lines, and an exhaustive edge-case table
- [x] Success criteria testable
- [x] Rollback is a single revert

---

## Completion Notes

Finished 26 December 2026.

- **Helpers:** `htmxTargetIs()` and `isHistoryRestore()` are in `HandlesHtmx` and as `Request` macros. Both use `app/Support/HtmxHeaders.php`, so there is one implementation.
- **Call sites:** the five controller checks and `v2/eggs/partials/backfill-modal.blade.php` use the helper.
- **Back:** all ten endpoints answer with a full page. The service worker treats such a request as a page (`SW_VERSION` `2026-12-26-2`).
- **Tests:** `HandlesHtmxTest` (every header in the edge-case table), `HtmxRequestContractTest` (Back on each endpoint, v1 and v2), plus both header formats in the dashboard, CRM, Eggs v2 and account tests.
- **Later:** `EnsurePremiumTier` answers Back with a full page too since Story 6.
