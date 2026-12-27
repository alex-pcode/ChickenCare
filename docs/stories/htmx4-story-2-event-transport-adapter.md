# Story: htmx 4 Migration - htmx Event & Transport Adapter Layer

**Epic:** `docs/stories/htmx4-migration-epic.md` — Story 2 of 7 (Phase A)
**Status:** Done, 26 December 2026 (commit `9f0ecc0`)
**Ships on:** htmx 2.0.8 (forward-compatible — no dependency change)

## User Story

As a developer,
I want every read of an htmx event's name, request and response to go through one adapter module,
So that htmx 4's event renames and its new event shape become a small, central edit instead of a hunt through 28 views and 5 scripts.

---

## Why This Story Is Early

htmx 4 changes two things about events:

1. **Names.** `htmx:beforeRequest` becomes `htmx:before:request`, four error events merge into `htmx:error`, and some events have no direct replacement.
2. **Shape.** Everything moves under `event.detail.ctx`. `detail.xhr`, `detail.successful`, `detail.requestConfig`, `detail.target`, `detail.elt` and `detail.shouldSwap` all stop existing.

The first version of this story covered only the names and three `detail.xhr` reads. The shape is the bigger problem: UI v2 reads those fields inline in its views, mostly to keep validation errors out of tables.

A renamed event never fires and gives no error. A missing field either throws (`detail.xhr.status`) or quietly reads as false (`detail.successful`), so a form saves but never shows it.

This story moves the reads behind helpers **now**, on htmx 2.0.8. Story 6 then only renames events. Story 3 also needs it for its CSRF listener.

---

## Event Shape: htmx 2.0.8 and 4.0.2

Read from the 4.0.2 source (`dist/htmx.js`), not from the migration guide.

| What the app needs | htmx 2.0.8 | htmx 4.0.2 |
|---|---|---|
| Requesting element | `detail.elt`, `detail.requestConfig.elt` | `detail.ctx.sourceElement` |
| Target | `detail.target` | `detail.ctx.target` — a **selector string** after `HX-Retarget` |
| Verb | `detail.requestConfig.verb` (lower case) | `detail.ctx.request.method` (upper case) |
| Path | `detail.requestConfig.path` | `detail.ctx.request.action` |
| Boosted | `detail.requestConfig.boosted` | `detail.ctx.request.headers['HX-Boosted'] === 'true'` |
| Request headers (writable) | `detail.headers` | `detail.ctx.request.headers` |
| Status | `detail.xhr.status` | `detail.ctx.response?.status` |
| Response header | `detail.xhr.getResponseHeader(name)` | `detail.ctx.response.headers.get(name)` |
| Response body | `detail.xhr.responseText` | `detail.ctx.text` |
| Successful | `detail.successful` | not provided — derive from the status |
| Cancel the swap | `detail.shouldSwap = false; detail.isError = true` | `event.preventDefault()` on `htmx:before:swap` |
| Network failure | `htmx:sendError`, status `0` | `htmx:error` with `ctx` but no `ctx.response` |
| Timeout | `htmx:timeout` | `htmx:error` with `ctx.request.signal.reason === 'timeout'` |

**Order also changes.** In htmx 4, `htmx:after:request` and then `htmx:response:error` fire **before** the swap. `v2-refresh.js` starts its refresh from `afterRequest`, so it needs a check (AC 9).

---

## Story Context

**Existing System Integration:**
- Existing namespace: `window.ChickenCare.htmx` holds `extractErrors()` and `resetForm()` (`app.js:310`). The adapter belongs there, not in a new global.
- Existing module shape: `resources/js/offline-queue.js`, with its test beside it in `offline-queue.test.js`.
- Technology: Vite 7, ES modules, htmx 2.0.8, Alpine.js 3.15

**JavaScript listeners — 14 in 5 files (2026-12-26):**

| File | Line | Event | Purpose |
|---|---|---|---|
| `app.js` | 765 | `beforeSwap` | 422 force-swap and Chart.js teardown |
| `app.js` | 781 | `beforeRequest` | skeleton show |
| `app.js` | 792 | `responseError` | skeleton hide, 419 redirect |
| `app.js` | 800 | `afterSwap` | skeleton hide |
| `app.js` | 804 | `sendError` | skeleton hide-all |
| `app.js` | 808 | `afterSettle` | UI version sync, route warmup, script re-execution |
| `offline-queue.js` | 953 | `beforeRequest` | remember allowlisted request |
| `offline-queue.js` | 954 | `sendError` | offline send-failure handling |
| `v2-refresh.js` | 121 | `afterRequest` | refresh the page's figures after a save |
| `v2-refresh.js` | 140 | `beforeSwap` | keep a JSON 422 out of the page |
| `v2-charts.js` | 196 | `load` | draw declared charts |
| `v2-charts.js` | 197 | `historyRestore` | draw charts after Back |
| `v2-history.js` | 8 | `beforeHistorySave` | mark teleported copies |
| `v2-history.js` | 15 | `afterSwap` | remove stale teleported copies |

**Listeners inside Blade scripts — 4:** `components/forms/submit-button.blade.php:18-19` and `components/v2/submit.blade.php:16-17`. Every form with a submit button depends on these.

**Inline bindings — 65 in 28 views:**

| UI | Bindings | Views |
|---|---|---|
| v2 | 42 | 16 |
| v1 | 23 | 12 |

The full list is under *Inline Binding Worklist* below.

**Change Scope (Story 2 only):**
- New adapter module with the event-name map and version-agnostic readers
- All 14 JavaScript listeners registered through it
- Every read of the old event fields, in JavaScript **and** in views, moved to the readers
- Config shim for `globalViewTransitions` → `transitions`

**Out of Scope:**
- Renaming the inline bindings (Story 6). htmx and Alpine resolve those names themselves, so they can't go through a map.
- The CSRF listener (Story 3)
- Removing the 422 force-swap (Story 7)
- Any change the user can see

**If v1 has been retired by the time this is built**, skip the v1 views: 23 bindings in 12 views, plus `components/forms/submit-button.blade.php` if nothing else uses it.

---

## Acceptance Criteria

### Functional Requirements

1. **Adapter module.** New `resources/js/htmx-adapter.js`:
   ```js
   export const HTMX_EVENTS = { /* logical name -> actual event name */ };
   export function onHtmx(logicalName, handler, target = document) {}
   export function requestOf(evt) {}      // { element, target, verb, path, boosted }
   export function responseOf(evt) {}     // { status, ok, text, header(name) }
   export function requestHeaders(evt) {} // the live, writable headers object
   export function cancelSwap(evt) {}
   export function isNetworkFailure(evt) {}
   export function applyHtmxConfig(htmx) {}
   ```
   - Works with both shapes in the table above
   - `HTMX_EVENTS` holds the **htmx 2.0.8** names in this story, and covers every event in the listener table plus `configRequest`
   - `onHtmx()` fails loudly on an unknown logical name
   - Attached to `window.ChickenCare.htmx` beside the existing helpers, so views can use it

2. **Readers.**
   - `verb` is always lower case
   - `target` is always an element or `null`. In htmx 4 a retargeted request holds a selector string, which the reader resolves.
   - `status` is `null`, never `undefined`, when there is no response
   - `ok` returns `detail.successful` on htmx 2 and is worked out from the status on htmx 4
   - **They differ for a 422 on v1 pages.** The handler at `app.js:766-769` sets `isError = false`, so htmx 2 reports a rejected save as successful and doesn't fire `responseError`. A form that runs `if (event.detail.successful) this.reset()` can clear itself on a validation error. v2 pages that set `isError` back to `true` are not affected. Keep this as it is here, add a test that records it, and leave the fix to Story 7.

3. **`cancelSwap(evt)`** does what each version needs: sets `shouldSwap` and `isError` on htmx 2, calls `preventDefault()` on htmx 4.

4. **`isNetworkFailure(evt)`** replaces the `status === 0` check at `offline-queue.js:924`.
   - On htmx 4 it is true only when `ctx` exists, `ctx.response` does not, and the signal reason isn't `timeout`
   - A timeout must **not** count: the server may have received the request, and queueing it again would save it twice

5. **`extractErrors()`** accepts the event as well as an XHR, and reads content type and body through `responseOf()`.

6. **All 14 JavaScript listeners** use `onHtmx()`, and their reads use the adapter. This includes the skeleton helpers (`app.js:340`, `:375-383`, `:522`) and `offline-queue.js:847`.

7. **Every inline read in the views** uses the helpers. The binding *names* stay as they are. For example:
   ```blade
   {{-- before --}}
   x-on:htmx:before-swap.window="if ($event.detail.xhr.status === 422 && $root.contains($event.detail.requestConfig.elt)) { $event.detail.shouldSwap = false; $event.detail.isError = true; }"
   {{-- after --}}
   x-on:htmx:before-swap.window="if (htmxEvent.responseOf($event).status === 422 && $root.contains(htmxEvent.requestOf($event).element)) { htmxEvent.cancelSwap($event) }"
   ```
   - Ten v2 views repeat the same "keep the 422 out of the page and list its messages" code. Move it into **one** shared helper instead of ten edited copies. Story 7 then has one place to change.

8. **Config shim.** `applyHtmxConfig()` replaces `app.js:17` and sets both `globalViewTransitions` and `transitions`. Keep the comment from `app.js:15-16`.

9. **`v2-refresh.js` and event order.** Confirm `refresh()` still gives the right result if `afterRequest` fires before the swap. `swapsFinished()` waits for `.htmx-swapping` and `.htmx-settling`, which htmx 4 also uses. Record the finding for Story 6.

### Integration Requirements

10. Behaviour on htmx 2.0.8 is **identical**. This is a pure refactor.
11. Skeletons, the offline queue, Chart.js teardown, script re-execution, page refresh after saving, and Back on v2 pages all work as before.

### Quality Requirements

12. **Adapter unit tests**, in `resources/js/htmx-adapter.test.js` like `offline-queue.test.js`, for every reader with an htmx 2 event and an htmx 4 event, including:
    - a retargeted htmx 4 event whose target is a selector string
    - network failure, timeout and swap error told apart
    - an unknown logical name failing loudly
13. **Guard:** no `'htmx:'` literal in `resources/js/` outside the adapter, and no `detail.xhr`, `detail.successful`, `requestConfig` or `shouldSwap` anywhere in `resources/` outside it.
14. **Browser verification**, in v2 and in v1 while it exists:
    - A rejected save shows its messages in the right place, on each of the ten v2 pages listed below
    - A successful save clears the form and shows the saved state
    - 419 redirects to `/login`
    - No stuck skeletons
    - Offline queueing and replay
    - View transitions on boosted links
15. `php artisan test --compact` shows no new failures, and `pnpm run build` succeeds

---

## Inline Binding Worklist

Story 6 renames these. Paths are relative to `resources/views/`.

**v2 — 42 in 16 views.** ★ marks the ten that handle a 422 in `before-swap`.

| View | Lines | Events |
|---|---|---|
| `v2/account/index` ★ | 28, 29, 30 | before-swap, before-request, response-error |
| `v2/batches/create` ★ | 14, 45, 46 | before-swap, before-request, response-error |
| `v2/batches/show` ★ | 45, 46, 114 | before-request, before-swap, after-request |
| `v2/batches/partials/composition-modal` ★ | 28, 29 | before-request, before-swap |
| `v2/batches/partials/laying-date-modal` ★ | 14, 15 | before-request, before-swap |
| `v2/crm/partials/tabs` | 21 | before-request |
| `v2/crm/reports` | 13 | pushed-into-history |
| `v2/customers/index` ★ | 12, 21, 33, 34, 75 | before-swap, before-request ×3, after-request |
| `v2/expenses/index` | 9, 14 | response-error, before-request |
| `v2/expenses/partials/form` | 11, 12, 13 | before-request, after-request, response-error |
| `v2/feed/index` ★ | 123, 124, 129, 130 | before-swap, response-error, before-request, after-settle |
| `v2/feed/partials/form` | 11, 12, 13 | before-request, after-request, response-error |
| `v2/flock/index` ★ | 29, 30, 31 | before-request, before-swap, response-error |
| `v2/flock/partials/event-form` | 19 | after-request |
| `v2/sales/index` ★ | 11, 20, 32, 33 | before-swap, before-request ×2, after-request |
| `v2/savings/index` ★ | 12, 13 | before-request, before-swap |

**v1 — 23 in 12 views:**

| View | Lines | Events |
|---|---|---|
| `batches/create` | 54, 55, 56 | before-request, after-request, response-error |
| `batches/show` | 165, 166 | before-request, after-request |
| `batches/partials/deaths-form` | 39, 40, 41 | before-request, after-request, response-error |
| `crm/index` | 101 | before-request |
| `crm/reports` | 19, 27 | before-request ×2 |
| `customers/index` | 50 | after-request |
| `eggs/index` | 106, 107 | before-request, after-request (Alpine) |
| `eggs/partials/duplicate-confirm` | 12 | after-request |
| `expenses/index` | 28, 29, 30 | before-request, after-request, response-error |
| `feed/index` | 28, 29, 30 | before-request, after-request, response-error |
| `flock/partials/event-form` | 22 | after-request |
| `sales/index` | 13 | after-request |

`eggs/index.blade.php:191` also mentions `htmx:targetError` in a comment.

**Alpine names:** v2 mostly uses `x-on:htmx:…`. The earlier worry that Alpine can't read `x-on:htmx:before:request` looks unfounded: its parser accepts colons in the event name (`alpinejs` 3.15.11, `module.esm.js:753`). Story 6 still confirms it in a browser.

---

## Technical Notes

- **Why the readers matter more than the names:** the upgrade checker finds old event names, but it doesn't report `detail.xhr`, `detail.successful`, `requestConfig` or `shouldSwap`. Only the guard in AC 13 catches those.
- **Key Constraints:**
  - No visible change
  - Don't rename inline bindings here
  - Don't add `htmx-2-compat` (epic Resolved Decision 2)

---

## Definition of Done

- [x] `htmx-adapter.js` created, exposed on `window.ChickenCare.htmx`, and unit tested with both event shapes
- [x] All 14 JavaScript listeners migrated
- [x] All reads in views migrated, with one shared helper for the 422 handling
- [x] `extractErrors()` and the submit buttons work with both shapes
- [x] Guard in place (AC 13)
- [x] `afterRequest` order finding recorded for Story 6
- [x] Browser verification complete
- [x] No new test failures; `pnpm run build` succeeds

---

## Risk and Compatibility

**Primary Risk:** a missed read. On htmx 2 nothing looks wrong, and after the bump a form silently stops reporting success or errors.

**Mitigation:** the AC 13 guard searches for the old field names, and the unit tests run every reader against an htmx 4 event before the bump.

**Secondary Risk:** the offline queue mistakes a timeout or swap error for a network failure and saves a record twice.

**Mitigation:** AC 4 defines the check, and AC 12 tests each kind.

**Rollback:** revert the commit and run `pnpm run build`. No dependency, schema or HTTP change.

---

## Scope Validation

- [x] Larger than first written: 28 views as well as the scripts. If one review is too much, split it into adapter and scripts first, then views.
- [x] No architectural decision outstanding
- [x] Every call site listed with file and line
- [x] Rollback is a single revert

---

## Completion Notes

Finished 26 December 2026.

- **Adapter:** `resources/js/htmx-adapter.js`, on `window.ChickenCare.htmx`, unit tested with both event shapes. The scripts and views read htmx events only through it.
- **Guards:** `htmx-adapter.test.js` for the scripts, `HtmxAdapterGuardTest` for the views.
- **422 on v2:** the repeated code became one helper, `holdRejected()`. Story 7 replaced it with `rejectedMessages()`.
- **Service worker tests:** `service-worker.test.js` is in this commit and belongs to Story 5.
- **`afterRequest` order (AC 9):** on htmx 4 `htmx:after:request` comes before the swap and is skipped when the send fails, so Story 6 maps `afterRequest` to `htmx:finally:request`.
