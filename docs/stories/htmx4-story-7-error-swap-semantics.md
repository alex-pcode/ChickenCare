# Story: htmx 4 Migration - Error-Swap Semantics & Timeout Hardening

**Epic:** `docs/stories/htmx4-migration-epic.md` — Story 7 of 7 (Phase B)
**Status:** Waiting on Story 6 (updated 2026-12-26: UI v2's own 422 handling added, two open questions answered)
**Ships on:** htmx 4

## User Story

As a user,
I want validation errors to appear exactly where they belong while server errors never leak an error page into my screen,
So that htmx 4's swap-all-responses default improves the experience instead of degrading it.

---

## Why This Story Is Separate From Story 6

Every other item in this epic is mechanical: rename an attribute, flip a map key, move an attribute onto its own element. This one is **behavioural design**, and it is the only place where htmx 4 changes what the user sees.

htmx 2 does not swap 4xx/5xx responses. htmx 4 swaps **all** responses except 204 and 304. The app currently has a hand-rolled workaround that force-swaps 422 precisely because htmx 2 refused to:

```js
// resources/js/app.js:765-769
htmxEventTarget.addEventListener('htmx:beforeSwap', function(evt) {
    if (evt.detail.xhr.status === 422) {
        evt.detail.shouldSwap = true;
        evt.detail.isError = false;
    }
    ...
```

UI v2 then works **against** that force-swap: ten views and `v2-refresh.js` cancel the swap again for a 422 and show the messages themselves. So v1 and v2 handle the same answer in opposite ways, and the policy below has to suit both, or v2 alone if v1 is retired.

Under htmx 4 that workaround is not just redundant — its premise is inverted. And the same default that fixes 422 for free also means a **500 error page gets injected into whatever partial target the request was aimed at**.

Keeping this out of Story 6 means the bump stays a near-zero-behaviour-delta commit that can be reverted cleanly. This story then changes behaviour deliberately, on its own, with its own tests.

---

## Story Context

**Existing System Integration:**
- `resources/js/app.js:765-779` — the 422 force-swap workaround plus Chart.js teardown (same listener, different concern — do not remove the teardown)
- `resources/js/app.js:792-798` — `responseError` handler: hides all skeletons, redirects to `/login` on 419
- `resources/js/app.js:311` — `extractErrors()`, parses error payloads
- Story 2's shared 422 helper, used by the ten ★ views in its worklist, and `resources/js/v2-refresh.js:140` (keeps a JSON 422 out of the page)
- `bootstrap/app.php:33-45` — **global** `ValidationException` renderable: when `HX-Request` is present, returns a `422` with an HTML fragment `<div class="form-errors" role="alert" aria-live="assertive">…</div>`
- `app/Http/Middleware/EnsurePremiumTier.php:17` — htmx-specific branch on `HX-Request`
- Form requests with htmx branches (`app/Http/Requests/`):

  | Answer on 422 | Requests |
  |---|---|
  | HTML, with `HX-Retarget` to an error region | `StoreEggEntryRequest`, `StoreEggDayTotalRequest`, `SaveEggGroupRequest`, `FillEggMonthRequest` |
  | JSON | `ExpenseRequest`, `StoreFlockBatchRequest`, `UpdatePreferencesRequest`, `UpdateProfileRequest` |
  | HTML fragment from `bootstrap/app.php`, no retarget | everything else |
- `public/sw.js` `classifyQueuedReplayResponse()` — replay-outcome classification, including a `/<html[\s>]/i` body check used to detect a session-expiry full page (pinned by Story 5)
- Technology: htmx 4, Laravel 13, Alpine.js 3

**Where errors land today:**

The egg-logging form at `resources/views/eggs/index.blade.php:99-108` posts with `hx-target="#egg-entries-body"` and `hx-swap="afterbegin"` — it targets the **table body**. Yet line 115 holds `<div id="egg-form-errors"></div>`, and the `before-request` handler at line 106 clears it, implying validation errors are expected to render there.

This was an open question. The answer for eggs: `StoreEggEntryRequest.php:22-26` sends `HX-Retarget: #egg-form-errors`, so the errors land in the right place. htmx 4 supports the same header.

It stays open for v1 forms whose request class doesn't retarget. AC 1 checks those.

**A rejected save counts as successful on v1 pages (found 2026-12-26):** because the force-swap sets `isError = false`, htmx 2 sets `detail.successful` to `true` for a 422 and doesn't fire `htmx:responseError`. Forms that reset on success can lose what was typed. On htmx 4 a 422 is never successful and `htmx:response:error` always fires, so this fixes itself. AC 1 should record which v1 forms it affects. Read from the code, not yet seen in a browser.

**Change Scope (Story 7 only):**
- Remove the obsolete 422 force-swap
- Define and implement an explicit per-status-class swap policy
- Route validation errors to a dedicated error region rather than the success target
- Confirm the timeout decision from Story 6 holds under real load

**Out of Scope:**
- Event renames, config renames, the dependency bump (Story 6)
- Redesigning validation UX or error copy — this story preserves the *user-visible outcome* while changing the mechanism
- Adopting htmx 4 features beyond what the status policy requires (`hx-status` is in scope precisely because it is the sanctioned mechanism here)

---

## Acceptance Criteria

### Functional Requirements — Establish the Baseline

1. **Current 422 behaviour documented empirically**, before any change, for at least these forms:

   | Form | `hx-target` | Where does the 422 fragment actually land today? |
   |---|---|---|
   | `eggs/index.blade.php:99` | `#egg-entries-body` | — |
   | `expenses/index.blade.php` | — | — |
   | `feed/index.blade.php` | — | — |
   | `batches/create.blade.php` | — | — |
   | `batches/partials/deaths-form.blade.php` | — | — |
   | `savings/partials/preferences.blade.php` | — | — |

   Skip v1 forms if v1 is retired. For v2, confirm instead that each of the ten ★ views in Story 2 shows its messages in its own error area.

   Captured in a browser against htmx 4 **with the workaround still present** (Story 6's end state). Record in Completion Notes. If validation errors currently land somewhere visually wrong, say so — that is a finding, not something to quietly fix under cover of this migration.

### Functional Requirements — Status Policy

2. **Explicit policy implemented** for every status class:

   | Status | Behaviour | Mechanism |
   |---|---|---|
   | **2xx** | swap into the element's target | htmx default |
   | **422** | swap the validation fragment into a **dedicated error region**, never the success target | `hx-status:422` targeting, or `noSwap` + an explicit handler |
   | **419** | do **not** swap; redirect to `/login` | `noSwap` + existing `responseError` handler |
   | **5xx** | do **not** swap a raw error page into a partial target; surface a user-facing error affordance | `htmx.config.noSwap` |
   | **204 / 304** | never swapped | htmx 4 default |
   | **403** | do **not** swap; show an error message | `noSwap` |

3. **The obsolete workaround removed.** The 422 block at `app.js:766-769` deleted, together with the v2 code that only exists to cancel it. The **Chart.js teardown in the same listener (`app.js:771-778`) must be preserved** — it is an unrelated concern that happens to share the handler.

4. **Validation errors get a dedicated region.** Every htmx form that can return 422 targets a real error container (the `#egg-form-errors` pattern at `eggs/index.blade.php:115`), not its success target.
   - Where a form lacks such a container, add one following the `#egg-form-errors` convention
   - The `before-request` clearing behaviour (`eggs/index.blade.php:106`) is applied consistently so stale errors do not persist across submits
   - The fragment from `bootstrap/app.php:43` keeps its `role="alert"` / `aria-live="assertive"` attributes — accessibility must not regress

5. **5xx never reaches a partial target.** A 500 from any htmx endpoint must not inject Laravel's error page (or, in production, the generic error page) into a table body, list region, or modal. The user sees a deliberate error affordance instead.

### Functional Requirements — Verify Server-Side Branches

6. `EnsurePremiumTier.php:17` returns the `partials.premium-gate` fragment with status **200**, not 403, so the swap policy doesn't affect it. Confirm it still appears in the right place.
7. All eight form requests in the table above re-verified under the new policy. The four that answer with JSON must never have it swapped into the page.
8. `bootstrap/app.php:33-45` global renderable re-verified — it is the single source of validation-error HTML for **all** htmx requests, so a change here affects every form. Prefer leaving it untouched and controlling behaviour client-side via the status policy.
9. **Service worker interaction verified.** `classifyQueuedReplayResponse()` in `sw.js` retries a 5xx, refreshes the token on 419, fails other non-2xx answers, and uses a `<html>` body check to detect session expiry. Confirm the new policy does not change what the service worker sees on replay. Story 5's classification tests must still pass.

### Functional Requirements — Timeout

10. **`defaultTimeout` confirmed under real conditions.** Story 6 set the value; this story validates it against the slowest real endpoints — CRM reports, savings financial summary, dashboard, and the 11 `WarmupRoutes` paths.
    - If a real request can exceed the configured timeout, either raise it with recorded evidence or add explicit handling so a timeout produces a user-visible message rather than a silent no-op
    - A timeout arrives via the consolidated `htmx:error` in htmx 4 — confirm the check in Story 6 AC 5 distinguishes it from a network send failure, since the two need different messages

### Quality Requirements

11. **Feature tests per status class**, asserting server-side response shape:
    - 422 returns the `form-errors` fragment with `role="alert"` for an htmx request
    - 419 returns a response the client redirects on
    - 500 returns an error response that the client does not swap into a partial target
    - The premium gate returns 200 with its fragment (AC 6)
12. **Browser tests per status class** (Chrome DevTools CLI) on at least the eggs and expenses forms, plus Customers and Batches in v2:
    - Submit invalid data → errors appear in the error region, **not** in the table body
    - Submit twice with errors → stale errors cleared, not stacked
    - Trigger a 500 (temporary forced error) → no error page injected, error affordance shown
    - Expire the session → redirect to `/login`
13. `EnsurePremiumTierMiddlewareTest` green
14. All form-request validation tests green: `--filter=Expense`, `--filter=EggEntry`, `--filter=FlockBatch`
15. Story 5's service-worker classification tests green (AC 9)
16. Full suite green: `php artisan test --compact`
17. `pnpm run build` succeeds
18. `vendor/bin/pint --dirty --format agent` clean
19. `docs/architecture/error-handling-strategy.md` updated — it documents the htmx 2 error model (`htmx:beforeSwap` / `htmx:responseError`) and the 422 workaround, all of which this story replaces

---

## Technical Notes

- **Integration Approach:** htmx 4's `hx-status:XXX` and `htmx.config.noSwap` are the sanctioned mechanisms for per-status behaviour, replacing the hand-rolled `beforeSwap` mutation. Prefer declarative `hx-status` at the element level for validation targeting, and global `noSwap` for the classes that should never swap (403, 419, 5xx).
- **Confirmed in 4.0.2:** the default is `noSwap: [204, 304]`. It accepts exact codes and patterns such as `'5xx'`, and an exact `noSwap` code wins over `hx-status` for the same code. `hx-status` must be on the requesting element or marked `:inherited`.
- **`htmx:response:error` still fires** for every 4xx and 5xx, before the swap step, even when `noSwap` applies. The 419 redirect keeps working.
- **Existing Pattern Reference:** `eggs/index.blade.php:115` (`#egg-form-errors` container) plus `:106` (clear-on-before-request) is the established convention — generalize it rather than inventing something new.
- **Why not just keep the force-swap:** under htmx 4 it fights the default instead of working around it, and it cannot express "swap 422 *somewhere else*" — which AC 1 may reveal is what the app actually needs.
- **Key Constraints:**
  - Preserve the Chart.js teardown when deleting the workaround (AC 3)
  - Preserve `role="alert"` / `aria-live="assertive"` (AC 4)
  - Do not redesign validation UX — same user-visible outcome, better mechanism
  - Prefer client-side policy over editing the global renderable at `bootstrap/app.php` (AC 8), since that renderable serves every form in the app

**Depends on:** Story 6

---

## Definition of Done

- [ ] AC 1 baseline recorded for the v1 forms still in use and the ten v2 views
- [ ] Status policy implemented for 2xx / 422 / 419 / 5xx / 204 / 304 / 403
- [ ] 422 workaround removed, with the v2 code that cancels it; Chart.js teardown preserved
- [ ] Every 422-capable form targets a dedicated error region with clear-on-submit
- [ ] 5xx proven not to inject an error page into any partial target
- [ ] `EnsurePremiumTier` htmx branch verified and recorded
- [ ] All eight htmx form-request branches verified
- [ ] Service-worker classification unaffected; Story 5 tests green
- [ ] `defaultTimeout` validated against the slowest real endpoints
- [ ] Feature tests per status class passing
- [ ] Browser tests per status class passing on eggs + expenses
- [ ] `php artisan test --compact` green; `pnpm run build` succeeds
- [ ] `docs/architecture/error-handling-strategy.md` updated

---

## Risk and Compatibility

**Primary Risk:** a 5xx error page gets injected into a partial target in production, showing users a stack trace or a nested error page inside a table.

**Mitigation:** AC 5 and AC 12 require an explicit forced-500 test in a browser, not just a unit assertion.

**Secondary Risk:** removing the force-swap silently breaks inline validation everywhere, since a single global renderable (`bootstrap/app.php:33-45`) feeds every form. One mistake affects all of them.

**Mitigation:** AC 1 establishes the real baseline first; AC 11-12 test both server shape and browser outcome; AC 8 keeps the shared renderable untouched by preference.

**Tertiary Risk:** validation errors land in the success target (e.g. a `<div>` inside `<tbody>`), producing invalid HTML that browsers silently relocate — visually broken and hard to diagnose.

**Mitigation:** this is exactly what AC 1 is designed to surface before any code changes.

**Fourth Risk:** the 60s default timeout aborts a legitimately slow report request, and the consolidated `htmx:error` makes it indistinguishable from a network failure, so the user sees the wrong message.

**Mitigation:** AC 10 requires validation against real endpoint timings and confirmation that the error discriminator separates timeout from send failure.

**Rollback:** restore the `app.js` force-swap block, remove the `noSwap` config and any `hx-status` attributes, revert the error-region additions. Independent of Story 6 — the app stays on htmx 4 with htmx-2-equivalent error behaviour. Requires `pnpm run build`.

**Compatibility Verification:**
- [ ] No database changes
- [ ] Server-side response shapes unchanged (policy is enforced client-side by preference)
- [ ] Accessibility preserved (`role="alert"`, `aria-live`)
- [ ] Validation UX outcome unchanged from the user's point of view

---

## Scope Validation

- [x] Completable in one focused session if Story 2 has already moved the v2 handling into one helper
- [x] **Design work required** — this is the one story in the epic where that is true, which is why it is isolated
- [x] Success criteria testable at both server and browser level
- [x] Rollback independent of the version bump

---

## Completion Notes

*(filled in by Dev)*

**AC 1 — where 422 fragments actually land today:**

| Form | `hx-target` | Actual 422 destination | Visually correct? |
|---|---|---|---|
| eggs | `#egg-entries-body` | — | — |
| expenses | — | — | — |
| feed | — | — | — |
| batches/create | — | — | — |
| batches/deaths-form | — | — | — |
| savings/preferences | — | — | — |

**`EnsurePremiumTier` htmx branch:** 200 with the `partials.premium-gate` fragment (read from the code, 2026-12-26)
**Mechanism chosen (`hx-status` vs `noSwap` + handler) and why:** —
**`defaultTimeout` validation — slowest observed endpoint:** —
**Timeout vs send-failure discrimination confirmed:** —
**Behaviour observed but deliberately not changed:** —
