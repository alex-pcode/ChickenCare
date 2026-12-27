# Story: htmx 4 Migration - Version Bump & Config Migration

**Epic:** `docs/stories/htmx4-migration-epic.md` — Story 6 of 7 (Phase B)
**Status:** Done, 27 December 2026 (commit `2f3bed3`)
**Ships on:** htmx 4 (this is the bump)

## User Story

As a developer,
I want the dependency bumped to htmx 4 GA with the event map, config keys, and remaining attributes migrated,
So that ChickenCare runs on htmx 4 with Phase A's hardening absorbing the breaking changes.

---

## Blocking Precondition

**htmx 4 is out of beta:** 4.0.0 on 2026-08-28, 4.0.1 on 2026-11-01, 4.0.2 on 2026-11-18. What remains is Stories 1-5.

npm's `latest` tag still points to 2.0.11 and htmx 4 is under `next`, so ask for the version explicitly. Read the changelog for anything after 4.0.2 before starting.

Verify before starting:
- [x] htmx 4.0 GA published to npm
- [x] Stories 1-5 complete (not deployed separately, they go out with this story)
- [x] Story 5's characterization net green on htmx 2.0.8 immediately before the bump

---

## Story Context

**Existing System Integration:**
- `package.json:20` — `"htmx.org": "^2.0.8"`, plus `pnpm-lock.yaml`
- `resources/js/htmx-adapter.js` — Story 2's event map and readers
- `resources/js/app.js` — `applyHtmxConfig()` call site (Story 2)
- `resources/views/layouts/app.blade.php:44` and `resources/views/v2/layouts/app.blade.php:44` — `hx-boost="true"`, the only remaining inheritance dependency
- 65 inline `hx-on::` / `x-on:htmx:` bindings in 28 views: 42 in v2, 23 in v1 (listed in Story 2)
- Technology: htmx 4, Vite 7, Alpine.js 3, Laravel 13

**Change Scope (Story 6 only):**
- Dependency bump and lockfile update
- Flip the adapter's event map to htmx 4 names, including the `htmx:error` consolidation
- Rename the inline event bindings
- Rename the config key
- Rename `hx-disabled-elt`, fix the `scroll:` syntax, retire `v2-history.js`
- `hx-boost:inherited`
- `hx-delete` form-inclusion fix
- Verify OOB ordering, `htmx.ajax()`, `HX-Target` format, and timeout behaviour

**Out of Scope:**
- Error-swap semantics for 4xx/5xx (Story 7) — the Story 2 force-swap workaround stays in place through this story so behaviour is preserved
- Any htmx 4 feature adoption (`hx-partial`, morph swaps, `hx-action`, `hx-validate`, View Transitions API) — epic Resolved Decision 5

---

## Acceptance Criteria

### Functional Requirements — Dependency

1. `package.json` `htmx.org` bumped with an explicit version, for example `pnpm add htmx.org@4.0.2`. A plain `pnpm update --latest` would stay on 2.x.
2. **No compat extension added.** `htmx-2-compat` is explicitly not used (epic Resolved Decision 2). `htmx.config.implicitInheritance` is **not** set to `true`.
3. `upgrade-check` run on `resources/`, with every finding fixed or explained in Completion Notes.
   - On 2026-12-26 it reported 59 findings in 28 files: 30 inheritance (mostly false alarms), 21 event names, 5 `hx-disabled-elt`, 2 `scroll:` and 1 config key
   - It needs Python. On this machine its own command fails to find it, and the output fails on the arrow character without UTF-8 mode. After installing the package, run: `py -X utf8 node_modules/htmx.org/dist/scripts/upgrade-check.py resources`
   - It does **not** find old event details (`detail.xhr` and the like), `HX-Target` comparisons, Back requests, or attributes set in PHP arrays and components. Passing it is not proof the migration is complete.

### Functional Requirements — Event Map

4. **`HTMX_EVENTS` flipped to htmx 4 names** in `resources/js/htmx-adapter.js`:

   | Logical name | htmx 2.0.8 (before) | htmx 4 (after) |
   |---|---|---|
   | `beforeRequest` | `htmx:beforeRequest` | `htmx:before:request` |
   | `afterRequest` | `htmx:afterRequest` | `htmx:after:request` |
   | `beforeSwap` | `htmx:beforeSwap` | `htmx:before:swap` |
   | `afterSwap` | `htmx:afterSwap` | `htmx:after:swap` |
   | `afterSettle` | `htmx:afterSettle` | `htmx:after:swap` — see below |
   | `configRequest` | `htmx:configRequest` | `htmx:config:request` |
   | `responseError` | `htmx:responseError` | `htmx:response:error` |
   | `sendError` | `htmx:sendError` | `htmx:error` |
   | `load` | `htmx:load` | `htmx:after:process` |
   | `pushedIntoHistory` | `htmx:pushedIntoHistory` | `htmx:after:history:push` |
   | `historyRestore` | `htmx:historyRestore` | none needed — see AC 32 |
   | `beforeHistorySave` | `htmx:beforeHistorySave` | none — see AC 32 |

   - Names checked against the 4.0.2 source on 2026-12-26
   - **`afterSettle`:** `htmx:after:settle` exists, but it no longer says which request it belongs to, and both users of this event need that (`app.js:808`, `v2/feed/index.blade.php:130`). `htmx:after:swap` has the request details and fires after settling, and the official checker suggests it too.
   - `v2/feed/index.blade.php:130` moves focus to the new row using `$event.target`. In htmx 4 that is the requesting element if it is still on the page. Check that focus still lands on the new row.

5. **`htmx:error` consolidation handled, not glossed over.** htmx 4 merges `sendError`, `swapError`, `targetError`, and `timeout` into one `htmx:error`. The adapter must let handlers discriminate:
   - `app.js:804` (`sendError` → skeleton `hideAll`) and `offline-queue.js:954` (`sendError` → offline handling) currently fire **only** on network send failure. Under a naive mapping they would also fire on swap errors, target errors, and timeouts.
   - htmx 4 has no error-kind field. Tell the kinds apart from the event, as Story 2's `isNetworkFailure()` does:

     | Kind | `detail.ctx` | `ctx.response` | `ctx.request.signal.reason` |
     |---|---|---|---|
     | Network failure | present | missing | not `timeout` |
     | Timeout | present | missing, or present if the body was still loading | `timeout` |
     | Swap or later error | present | present | not `timeout` |
     | Script or trigger error | missing | — | — |

   - Skeletons should hide for every kind
   - **`offline-queue.js` is the sensitive one:** firing offline-queue logic on a *swap* error would enqueue a request that actually reached the server. Cover this with a test.

6. **Story 2's readers verified against real htmx 4 events** in a browser: status, body, headers, element, target, verb, boosted and `cancelSwap()`. The status is at `detail.ctx.response.status`; there is no `detail.response`.
7. **Offline queue re-verified.** A dropped connection queues the save. A timeout does not.
8. **`extractErrors()` verified** with a real JSON 422 on htmx 4.

### Functional Requirements — Inline Bindings

9. **All inline bindings renamed.** `hx-on::` and `x-on:htmx:` follow the same pattern:
   - `before-request` → `before:request`
   - `after-request` → `after:request`
   - `response-error` → `response:error`
   - `before-swap` → `before:swap`
   - `after-settle` → `after:swap`
   - `pushed-into-history` → `after:history:push` (`v2/crm/reports.blade.php:13`)

   Also the four `addEventListener` calls in `components/forms/submit-button.blade.php:18-19` and `components/v2/submit.blade.php:16-17`.

   Story 2's *Inline Binding Worklist* has all 65, with files and lines. Search again before starting, since v2 is still changing. The v1 ones, skipped if v1 is retired:

   | File | Lines |
   |---|---|
   | `batches/show.blade.php` | 165, 166 |
   | `batches/create.blade.php` | 54, 55, 56 |
   | `batches/partials/deaths-form.blade.php` | 39, 40, 41 |
   | `expenses/index.blade.php` | 28, 29, 30 |
   | `feed/index.blade.php` | 28, 29, 30 |
   | `crm/reports.blade.php` | 19, 27 |
   | `crm/index.blade.php` | 101 |
   | `eggs/partials/duplicate-confirm.blade.php` | 12 |
   | `customers/index.blade.php` | 50 |
   | `sales/index.blade.php` | 13 |
   | `flock/partials/event-form.blade.php` | 22 |
   | `eggs/index.blade.php` | 106, 107 |

10. **Alpine bindings confirmed.** Most v2 bindings are Alpine's `x-on:htmx:…`, so this now matters across the app, not on one page.
    - Alpine 3.15.11 accepts colons in event names (`module.esm.js:753`), so `x-on:htmx:before:request` should work, also with `.window`
    - Confirm it in a browser on one page **before** renaming the rest
11. `eggs/index.blade.php:191` Blade comment updated — it explains a `htmx:targetError` behaviour, and that event no longer exists

### Functional Requirements — Config & Attributes

12. **Config key renamed** in `applyHtmxConfig()`. All names confirmed in 4.0.2:

    | htmx 2.0.8 | htmx 4 |
    |---|---|
    | `globalViewTransitions` | `transitions` |
    | `defaultSwapStyle` | `defaultSwap` |
    | `historyEnabled` | `history` |
    | `timeout` | `defaultTimeout` |

    Only `globalViewTransitions` is currently set (`app.js:17`, via Story 2's shim). Drop the htmx-2 key once verified, or keep both harmlessly — state which and why.

13. **`hx-boost:inherited`.** Line 44 of both `layouts/app.blade.php` and `v2/layouts/app.blade.php` changed from `hx-boost="true"` to `hx-boost:inherited="true"`.
    - `upgrade-check` doesn't report this one
    - Links and forms with their own `hx-boost="false"` must stay unboosted
    - This is the one attribute that cannot be de-inherited (boosting every link individually is impractical)
    - Verify boosted navigation works across the app afterwards — if it does not, every link in the application silently degrades to a full page load

14. **`defaultTimeout` decided explicitly.** htmx 4 defaults to 60s; htmx 2 had no timeout. Set `htmx.config.defaultTimeout` deliberately:
    - `0` preserves today's behaviour exactly (recommended default)
    - Any other value requires a recorded justification and a check against the slowest route (use `WarmupRoutes` timings as evidence)

15. **`hx-delete` form inclusion.** htmx 4 no longer auto-includes enclosing form data on `hx-delete`. For every `hx-delete` site, determine whether it depends on enclosing form data and add `hx-include="closest form"` where it does.
    - Bare-button sites outside a form (`batches/partials/event-row.blade.php:40`, `batches/partials/death-row.blade.php:34`, `customers/partials/entry-row.blade.php`, `sales/partials/entry-row.blade.php`, `flock/partials/event-actions.blade.php`) need **no** `hx-include` — they carry no form data and get CSRF from Story 3's header listener
    - A button with `hx-delete` inside a form needs it **only if** the server uses those fields
    - `eggs/v2/partials/groups.blade.php:44` has `hx-delete` on the form itself. htmx 4 still sends that form's fields, so it needs nothing.

16. **OOB swap ordering verified.** htmx 4 swaps main content first, then OOB elements (htmx 2 did the reverse). Verify final DOM state is correct for:
    - `eggs/partials/stats.blade.php` and `eggs/partials/stats-refresh.blade.php` — the `hx-swap-oob` sites
    - The `eggLogged from:body` trigger chain (`eggs/index.blade.php:179-184`)
    - Cross-tab `HX-Trigger` refreshes: `expenses:changed`, `crm:changed`, `flock:changed`, `feed:changed`
    - `HX-Trigger` events now fire **after** the swap

17. **`htmx.ajax()` re-verified.** Four call sites pass `{target, swap}`: `crm/partials/tab-reports-overview.blade.php:23`, `crm/partials/tab-customers.blade.php:146`, `v2/crm/partials/tab-reports-overview.blade.php:36`, `v2/crm/partials/tab-customers.blade.php:109`. 4.0.2 accepts the same options.

18. **`HX-Target` format confirmed.** Story 1 made server-side comparisons format-agnostic. Confirm that all six call sites in Story 1 still route correctly. Also confirm the two **manual** `HX-Target` overrides (`crm/partials/tab-reports-overview.blade.php:12`, `tab-reports-customer.blade.php:6`) still work — they set the bare-id format by hand and Story 1's helper accepts both.

### Integration Requirements

19. Story 5's characterization net re-run. Every failure triaged as either an **intended** htmx 4 change (test updated, justification recorded) or an **accidental** regression (fixed). No test loosened without a written reason.
20. **Back navigation decided.** The Back request has no `HX-Boosted`, so it is never served from the 5-second cache. Compare its speed with Story 5's baseline, then either accept it or add the official `hx-history-cache` extension. The extension would be an exception to Resolved Decision 5, so ask first.
21. Story 4's `HtmxInheritanceGuardTest` allowlist updated: the entry for each layout becomes `hx-boost:inherited`
22. Service worker verified against htmx 4 request headers — `isHtmxFragmentRequest()` and `isAppHtmlRequest()` still classify correctly (Story 5 AC 4 pinned these)
23. Offline queue verified end to end: go offline, submit an allowlisted write, reconnect, confirm replay
24. Story 3's CSRF listener verified working — confirm a bare-button delete succeeds, which proves `configRequest` fired under its new htmx 4 name

### Quality Requirements

25. Full suite green: `php artisan test --compact`
26. `pnpm run build` succeeds; bundle size delta recorded (htmx 4 bundles core extensions)
27. Browser verification per feature area (Chrome DevTools CLI, light + dark): eggs, expenses, feed, batches, flock, CRM, customers, sales, savings, account — for each, one create, one edit, one delete, one modal, one paginated/sorted table
28. Boosted navigation verified across all 11 `WarmupRoutes` routes
29. `docs/architecture/frontend-architecture.md`, `docs/architecture/error-handling-strategy.md`, `docs/architecture/security-and-performance.md` updated — all three document htmx 2 event names
30. `DEPLOY.md` updated with the htmx 4 asset-rebuild note
31. `vendor/bin/pint --dirty --format agent` clean

### UI v2 Requirements (added 2026-12-26)

32. **History scripts.**
    - `v2-history.js` cleans up after htmx 2's restored snapshots, which htmx 4 doesn't make. Remove it once a browser check shows dialogs and other teleported parts appear once after Back.
    - The `historyRestore` listener at `v2-charts.js:197` can go: the page is processed again after Back, which fires `htmx:after:process`
33. **`hx-disabled-elt` → `hx-disable`** in five places: `dashboard/v2/partials/logger.blade.php:52`, `eggs/v2/partials/calendar.blade.php:142`, `eggs/v2/partials/day.blade.php:43`, `eggs/v2/partials/groups.blade.php:33` and `:70`.
    - **Remove** the sixth, `eggs/v2/board.blade.php:17`. It is set to `unset` to stop inheritance, which htmx 4 doesn't do, and htmx 4 would look for an element called "unset". `upgrade-check` misses it because it is in a PHP array.
    - Nothing uses the old `hx-disable`, so the names don't clash
34. **Scroll syntax.** `scroll:#event-form-container:top` → `scroll:top scrollTarget:#event-form-container` in `v2/flock/partials/event-actions.blade.php:4` and `flock/partials/event-actions.blade.php:7`
35. **`v2-refresh.js`** verified on every page with `data-refresh`: figures update once after a save, focus returns to the right place, and an open edit row survives. `afterRequest` now fires before the swap (Story 2 AC 9).

---

## Technical Notes

- **Integration Approach:** Phase A reduced this story to a mapping flip plus a bounded list of textual renames. Its job is verification breadth, not invention.
- **Key Constraints:**
  - No compat shim, no `implicitInheritance` (AC 2)
  - Story 2's 422 force-swap workaround **stays** through this story — removing it is Story 7. Keeping it means this story's behaviour delta is as close to zero as possible.
  - Names and shapes here were checked against 4.0.2. Check the changelog if a later version is used.
- **Highest-uncertainty items, do first:** Back on v2 pages (AC 20, 32), the 422 handling in v2 (AC 6), and `v2-refresh.js` (AC 35).

**Depends on:** Stories 1-5 complete

---

## Definition of Done

- [x] htmx 4 GA in `package.json` + `pnpm-lock.yaml`; no compat extension
- [x] Every `upgrade-check` finding fixed or explained
- [x] Event map flipped
- [x] `htmx:error` consolidation discriminated; offline-queue false-trigger test passing
- [x] Story 2's readers and `extractErrors()` verified in a browser
- [x] All inline bindings renamed; Alpine bindings browser-verified
- [x] Config key migrated; `defaultTimeout` decided with justification
- [x] `hx-disabled-elt`, scroll syntax and `v2-history.js` handled
- [x] Back verified in v1 and v2, online and offline
- [x] `hx-boost:inherited` applied; boosted navigation verified on all 11 routes
- [x] `hx-delete` form-inclusion audited across all sites
- [x] OOB ordering and all three cross-tab trigger flows verified
- [x] `htmx.ajax()` and `HX-Target` (both formats, incl. manual overrides) verified
- [x] Story 5's net re-run, every delta triaged in writing
- [x] Story 4's guard allowlist updated
- [x] Offline queue + service worker + CSRF listener verified end to end
- [x] Per-area browser verification complete
- [x] Architecture docs (3 files) + `DEPLOY.md` updated
- [x] `php artisan test --compact`: no new failures (only the 26 failures known from before the migration); `pnpm run build` succeeds

---

## Risk and Compatibility

**Primary Risk:** `hx-boost:inherited` silently fails, degrading every link in the application to a full page load — functional but a significant UX and performance regression, and easy to miss in tests since pages still work.

**Mitigation:** AC 13 and AC 28 require explicit boosted-navigation verification across all 11 warmed routes, not a spot check.

**Secondary Risk:** the `htmx:error` consolidation causes `offline-queue.js` to enqueue requests that actually reached the server, producing duplicate writes on replay.

**Mitigation:** AC 5 requires kind discrimination plus a specific test for the false-trigger case.

**Tertiary Risk:** Back is slower or leaves duplicate dialogs on v2 pages.

**Mitigation:** AC 20 and AC 32 require a browser check against Story 5's baseline.

**Fourth Risk:** v2 changes between this audit and the bump, so the lists here miss new code.

**Mitigation:** Story 2's guard and Story 4's guard test catch new code. AC 9 asks for a fresh search.

**Rollback:** revert `package.json` + `pnpm-lock.yaml` to `htmx.org@^2.0.8`, revert the event map, config key, attribute and binding renames, and restore `v2-history.js`. This is simplest as one commit. Because Phase A is version-agnostic, this returns to a fully working state **without** unwinding Stories 1-5. Run `pnpm install && pnpm run build`.

**Compatibility Verification:**
- [x] No database changes
- [x] Server-side HTTP contract unchanged (Story 1 widened `HX-Target` acceptance; nothing narrowed)
- [x] No SCSS or visual design changes
- [x] Bundle size delta recorded and acceptable

---

## Scope Validation

- [x] Larger than a standard brownfield story — justified: an atomic dependency bump cannot be split without leaving the app on a half-migrated htmx
- [x] No design or architecture work required — Phase A did that
- [x] Every change site enumerated with file and line
- [x] Rollback is a clean revert to a known-good state

---

## Completion Notes

Finished 27 December 2026.

**How it was checked:** 219 browser checks (every area in v1 and v2) ran against the same seeded data on htmx 2.0.8 and on 4.0.2, and every difference was looked at. PHP suite: the same 26 failures as before the migration, no new ones. The browser checks ran in light mode; dark mode followed with Story 7. No styles changed.

**htmx 4 version used:** 4.0.2, pinned

**`upgrade-check` output:** 46 findings, none of them to fix:
- 32 inheritance: elements that contain requesting elements which carry the attributes themselves. `HtmxInheritanceGuardTest` checks this properly.
- 9 event names, all in the adapter and its tests, which still read htmx 2's events on purpose
- 5 `hx-disable`: already the new meaning (disable while saving)

**Different from these stories:**
- `afterRequest` maps to `htmx:finally:request`, not `htmx:after:request`. The latter comes before the swap and is skipped when the send fails.
- `htmx.ajax()` needs a `source`. Without one, `HX-Target` says `body` and the server answers a tab with the whole page. Guarded in `HtmxAdapterGuardTest`.
- When a field asks again while its last request runs, htmx 4 keeps the first waiting request, not the last. Search, date and report fields now have `hx-sync="this:queue last"`.
- htmx 4 repeats a queued second submit with the old values. `createSubmitGuard()` drops it.
- A view transition skips `swap:` delays (`keepSwapDelay()`) and reports the swap only after the fade (`reportSwapsBeforeCrossfadeEnds()`).
- `noSwap` lists the error codes already in this story, so that errors stay out of the page as on htmx 2. Story 7 replaced the list.
- `HX-Trigger` comes after the swap, so a v1 batch dialog was gone before its `modal:close` arrived and left the page unable to scroll. `flockModal` now unlocks when it is removed.

**Alpine bindings (AC 10):** `x-on:htmx:before:request` and the `.window` form work.

**`defaultTimeout`:** 0, as on htmx 2

**Back (AC 20, 32):** the official `hx-history-cache` extension is in, as agreed with the owner: their server is slow and Back should stay instant. Median 23-35 ms against 24-38 ms on htmx 2, without a request. `v2-history.js` became `history-cache.js`, for v1 too, and drops the copies when someone signs out or another user signs in.

**Story 5 net:** all server and service worker tests pass unchanged. Intended differences in the browser:
- Back no longer leaves skeletons, a second password dialog or a locked page behind
- Delete now shows its toast ("Expense deleted.")
- Offline Back works with the extension's copies
- After adding or editing a customer on the v1 CRM tab, you stay on Customers instead of landing on Sales
- "Import historical data" on the v1 Account page can be closed and saved (it could not before)

**Not changed:** if the connection drops after the server has saved, the offline queue still sends the save again and creates a second record, as on htmx 2.

**Bundle size:** `app.js` 166.5 KB to 135.4 KB (gzip 51.4 KB to 46.8 KB), extension included
