# Story: htmx 4 Migration - Eliminate CSRF Header Inheritance

**Epic:** `docs/stories/htmx4-migration-epic.md` — Story 3 of 7 (Phase A)
**Status:** Done, 26 December 2026 (commit `fb92c99`)
**Ships on:** htmx 2.0.8 (forward-compatible — no dependency change)
**Severity:** Highest in the epic

## User Story

As a developer,
I want the CSRF token attached to every htmx request without relying on attribute inheritance,
So that htmx 4's explicit-inheritance model cannot break every delete operation in the application.

---

## Why This Story Exists

`resources/views/layouts/app.blade.php:44-45`, and the same two lines in `resources/views/v2/layouts/app.blade.php:44-45`:

```blade
<body hx-boost="true"
      hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>
```

These two `<body>` attributes are the implicit-inheritance dependency that matters most: every htmx-enabled element in the application inherits them. Almost every requesting element declares its own `hx-target` / `hx-swap`, in v1 and v2 alike. The smaller exceptions are the loading indicators (AC 4) and `hx-sync` (Story 4).

Under htmx 4, inherited attributes require the `:inherited` modifier. Without it, `hx-headers` on `<body>` applies to `<body>` alone and the CSRF token stops propagating.

### Precise impact (verified by file read, 2026-07-27 and 2026-12-26)

Not every request breaks. The failure is concentrated and specific:

| Request shape | Token source today | Under htmx 4 without a fix | Verdict |
|---|---|---|---|
| **Bare `<button hx-delete>` outside any form** | inherited `hx-headers` only | no header, no `_token` in body | **419 — breaks** |
| **`hx-delete` on a button inside a form** | inherited header + form `_token` | header gone, **and** htmx 4 no longer auto-includes enclosing form data on `hx-delete` | **419 — breaks** |
| `hx-delete` on the `<form>` itself (`eggs/v2/partials/groups.blade.php:44`) | inherited header + form `_token` | header gone, but htmx 4 still sends the form's own fields | survives |
| Form-based `hx-post` / `hx-put` / `hx-patch` with `@csrf` | inherited header + form `_token` | header gone, but `_token` still serialized from the form body | survives |
| `hx-get` | n/a | n/a | survives |

So the concrete blast radius is **nearly every delete operation in the application**, plus a latent fragility on any future non-form mutation.

Confirmed bare-button `hx-delete` sites (no enclosing form, no `@csrf`):

| File | Line |
|---|---|
| `resources/views/batches/partials/event-row.blade.php` | 40 |
| `resources/views/batches/partials/death-row.blade.php` | 34 |
| `resources/views/customers/partials/entry-row.blade.php` | 20 |
| `resources/views/sales/partials/entry-row.blade.php` | 26 |
| `resources/views/flock/partials/event-actions.blade.php` | 15 |
| `resources/views/v2/batches/partials/event-row.blade.php` | 19 |
| `resources/views/v2/batches/partials/death-row.blade.php` | 17 |
| `resources/views/v2/customers/partials/entry-row.blade.php` | 16 |
| `resources/views/v2/sales/partials/entry-row.blade.php` | 26 |
| `resources/views/v2/flock/partials/event-actions.blade.php` | 7 |

Delete dialogs, also buttons: `components/modals/confirm-delete.blade.php:11`, `components/v2/confirm-delete.blade.php:17`, `eggs/partials/delete-confirm-modal.blade.php:11`, `expenses/partials/delete-confirm-modal.blade.php:7`, `feed/partials/delete-confirm-modal.blade.php:7`.

The `hx-boost="true"` attribute on the same element is also inherited, but its failure mode is graceful degradation (links become full page loads) rather than a functional break. It is handled in Story 6 with `:inherited`, because unlike `hx-headers` it has no non-inheritance equivalent.

---

## Story Context

**Existing System Integration:**
- Views: `resources/views/layouts/app.blade.php:44-45` and `resources/views/v2/layouts/app.blade.php:44-45`
- Views with an inherited `hx-indicator`: `expenses/index.blade.php:92`, `v2/expenses/index.blade.php:50`, `v2/feed/index.blade.php:156`. The sort and page links inside inherit it.
- Module: `resources/js/htmx-adapter.js` (created in Story 2) — this story registers a listener through it
- Middleware: Laravel's default `VerifyCsrfToken` (no project customization — confirmed absent from `bootstrap/app.php`)
- Technology: Laravel 13, htmx 2.0.8, Blade
- Follows pattern: the `htmx:configRequest` event is htmx's sanctioned hook for mutating outgoing request headers, and htmx 4's own migration guide directs removed-attribute use cases (`hx-params`) to this same event

**Change Scope (Story 3 only):**
- Attach the CSRF token via a `configRequest` listener instead of an inherited attribute
- Remove `hx-headers` from `<body>` in both layouts
- De-inherit `hx-indicator` in the three views above
- Verify the other `hx-headers` and `hx-confirm` sites genuinely sit on their own requesting element

**Out of Scope:**
- `hx-boost` on `<body>` — deferred to Story 6 (`:inherited`, no alternative exists)
- `hx-delete` form-data inclusion (`hx-include="closest form"`) — Story 6, a bump-time behaviour change
- The htmx 4 event name for `configRequest` — Story 2's adapter map handles it, Story 6 flips it

---

## Acceptance Criteria

### Functional Requirements

1. **CSRF token injected via `configRequest`.** In `resources/js/app.js`, registered through the Story 2 adapter:
   ```js
   onHtmx('configRequest', (evt) => {
       requestHeaders(evt)['X-CSRF-TOKEN'] = csrfToken();
   });
   ```
   - Applies to **every** htmx request regardless of element, nesting, or inheritance
   - Works identically in htmx 2.0.8 (`htmx:configRequest`) and htmx 4 (`htmx:config:request`) because the event name resolves through `HTMX_EVENTS` and the headers through Story 2's `requestHeaders()`
   - **Don't write `evt.detail.headers`.** It exists on htmx 2 only. htmx 4 keeps the headers in `evt.detail.ctx.request.headers`, so the original version of this story would have thrown on every request after the bump.

2. **Token source.** The token is read from the `<meta name="csrf-token">` tag, which is already in all four layouts (`app` and `guest`, v1 and v2, line 6).
   - **Read it on every request, don't cache it.** `offline-queue.js:198-201` updates that tag when it refreshes the session, so a cached copy would go stale and cause 419s.
   - If the meta tag is missing, log a clear developer error rather than silently sending no token

3. **`hx-headers` removed from `<body>`** in both layouts (line 45). `hx-boost="true"` on line 44 **stays unchanged** in this story.

4. **`hx-indicator` de-inherited.** `expenses/index.blade.php:92` — the `hx-indicator="#records-spinner"` currently on `<section class="expenses__records">` is moved onto each element inside that actually issues a request (the sort links and the Previous / page-number / Next links in `expenses/partials/records-table.blade.php`).
   - In v2, `v2/expenses/index.blade.php:50` and `v2/feed/index.blade.php:156` put it on the card. Sort links take extra attributes through `x-v2.table.th`; `x-v2.pagination` needs a new `indicator` prop for its links.
   - Verify the loading spinner still appears during sort and pagination requests

5. **Self-declaration verified, not assumed.** Confirm by file read that each of these sits on an element that also carries a request verb (`hx-get`/`hx-post`/`hx-put`/`hx-patch`/`hx-delete`) — and if any does not, de-inherit it in this story:

   | File | Line | Attribute |
   |---|---|---|
   | `batches/partials/deaths-form.blade.php` | 38 | `:hx-headers` (Accept: application/json) |
   | `batches/create.blade.php` | 53 | `:hx-headers` (Accept: application/json) |
   | `feed/index.blade.php` | 27 | `:hx-headers` (Accept: application/json) |
   | `expenses/index.blade.php` | 27 | `:hx-headers` (Accept: application/json) |
   | `crm/partials/tab-reports-overview.blade.php` | 12 | `hx-headers` (manual `HX-Target` override) |
   | `crm/partials/tab-reports-customer.blade.php` | 6 | `hx-headers` (manual `HX-Target` override) |
   | `batches/partials/event-row.blade.php` | 43 | `hx-confirm` |
   | `batches/partials/death-row.blade.php` | 37 | `hx-confirm` |
   | `customers/partials/entry-row.blade.php` | 21 | `hx-confirm` |
   | `sales/partials/entry-row.blade.php` | 27 | `hx-confirm` |
   | `flock/partials/event-actions.blade.php` | 18 | `hx-confirm` |
   | `v2/batches/create.blade.php` | 44 | `:hx-headers` (Accept: application/json) |
   | `v2/expenses/partials/form.blade.php` | 10 | `:hx-headers` (Accept: application/json) |
   | `v2/feed/partials/form.blade.php` | 10 | `:hx-headers` (Accept: application/json) |
   | `v2/batches/partials/event-row.blade.php` | 20 | `hx-confirm` |
   | `v2/batches/partials/death-row.blade.php` | 18 | `hx-confirm` |
   | `v2/customers/partials/entry-row.blade.php` | 17 | `hx-confirm` |
   | `v2/sales/partials/entry-row.blade.php` | 27 | `hx-confirm` |
   | `v2/flock/partials/event-actions.blade.php` | 10 | `hx-confirm` |

   `hx-sync` on the batches tables is handled in Story 4.

6. **The two manual `HX-Target` overrides keep working.** `crm/partials/tab-reports-overview.blade.php:12` and `tab-reports-customer.blade.php:6` set `hx-headers='{"HX-Target": "crm-reports-content"}'` explicitly (a workaround for `hx-target="this"`). Because the new `configRequest` listener assigns only the `X-CSRF-TOKEN` key, these app-set headers must survive untouched.
   - **Critical:** the listener must **assign a single key**, never replace the headers object wholesale — doing so would destroy these overrides and silently break CRM reports
   - These use the htmx-2 bare-id format and are app-controlled, so they continue to match Story 1's format-agnostic helper

### Integration Requirements

7. All existing delete flows keep working on htmx 2.0.8: batch events, batch deaths, customers, sales, flock events, eggs, expenses, feed
8. All existing form submissions keep working: eggs, expenses, feed, batches (create/events/deaths/composition/laying-date), savings preferences, account profile/farm
9. Laravel's `VerifyCsrfToken` continues to accept the token — no middleware change, no `$except` additions
10. The `@csrf` hidden inputs in forms stay in place as a defence-in-depth fallback — this story adds a header path, it does not remove the body-token path
11. Boosted navigation (`hx-boost` on `<body>`) is unaffected

### Quality Requirements

12. **Feature test — the regression that would have caught this.** A test asserting a **bare-button** `hx-delete` request succeeds when the CSRF token arrives **only** as an `X-CSRF-TOKEN` header with no `_token` in the body. This is the exact shape htmx 4 will produce, and it must pass on htmx 2.0.8 today.
13. **Feature test** asserting a request with **no** CSRF token in either location is rejected with 419 — proving the test above is actually exercising CSRF and not passing vacuously
14. **Unit/browser test** asserting the `configRequest` listener sets `X-CSRF-TOKEN` without clobbering keys already in the headers object, with an htmx 2 event and an htmx 4 event (directly covers AC 6)
15. **Browser verification** (Chrome DevTools CLI): perform one delete from each bare-button site, in v2 and in v1 while it exists, and confirm 2xx, plus one CRM reports view switch confirming the manual `HX-Target` override still routes to the partial
16. Full suite green: `php artisan test --compact`
17. `pnpm run build` succeeds
18. `vendor/bin/pint --dirty --format agent` clean (if any PHP touched)

---

## Technical Notes

- **Integration Approach:** `htmx:configRequest` (`htmx:config:request` on htmx 4) fires before every htmx request with a mutable headers object. Assigning one key there is equivalent to the inherited attribute but independent of DOM position — which is precisely what htmx 4's inheritance change demands. htmx 4's own migration guide points removed-attribute use cases at this same event, confirming it is the sanctioned path.
- **Why not `hx-headers:inherited`?** That syntax does not exist in htmx 2.0.8, so it cannot ship in Phase A (epic Resolved Decision 4). The `configRequest` approach is version-agnostic and strictly more robust.
- **Why not rely on the `@csrf` body token alone?** Bare-button `hx-delete` sites have no enclosing form, and htmx 4 additionally stops auto-including enclosing form data on `hx-delete`. The header path is the only mechanism that covers all shapes.
- **Existing Pattern Reference:** `layouts/app.blade.php:44-45` (current inherited approach being replaced); `resources/js/htmx-adapter.js` from Story 2 (`onHtmx` registrar).
- **Key Constraints:**
  - Assign one header key; never replace the `headers` object (AC 6)
  - Do not remove `hx-boost` (Story 6)
  - Do not remove `@csrf` hidden inputs (AC 10)
  - Do not touch `VerifyCsrfToken` or add CSRF exceptions

**Depends on:** Story 2 (adapter provides `onHtmx('configRequest', ...)`)

---

## Definition of Done

- [x] `configRequest` listener registered through the Story 2 adapter, assigning only `X-CSRF-TOKEN`
- [x] `hx-headers` removed from both layouts; `hx-boost` untouched
- [x] `hx-indicator` de-inherited in v1 Expenses, v2 Expenses and v2 Feed
- [x] All sites in the AC 5 table verified self-declared (or fixed)
- [x] Header-only CSRF feature test passing; no-token 419 test passing
- [x] Header-preservation test covering the CRM manual `HX-Target` overrides
- [x] Browser pass: every bare-button delete + 1 CRM reports switch
- [x] `php artisan test --compact`: no new failures (only the 26 failures known from before the migration)
- [x] `pnpm run build` succeeds

---

## Risk and Compatibility

**Primary Risk:** the listener replaces the headers object instead of assigning into it, silently destroying the two manual `HX-Target` overrides and breaking CRM reports.

**Mitigation:** AC 6 states the constraint explicitly; AC 14 tests it directly.

**Secondary Risk:** the meta tag is missing on some layout variant (e.g. an auth layout), so requests from those pages lose CSRF.

**Mitigation:** AC 2 requires a loud developer error when the tag is absent. Verify every layout under `resources/views/layouts/` carries the tag, not just `app.blade.php`.

**Tertiary Risk:** a cached token goes stale after session regeneration (e.g. login), causing 419s on the first mutation afterwards.

**Mitigation:** AC 2 reads the token on every request.

**Rollback:** revert the commit — restores `hx-headers` on `<body>` and removes the listener. No dependency, schema, or migration change. Requires `pnpm run build`.

**Compatibility Verification:**
- [x] No HTTP contract change — the same header arrives by a different mechanism
- [x] No database changes
- [x] No UI changes (the `hx-indicator` move is behaviour-preserving)
- [x] Performance impact nil (one lookup and one assignment per request)

---

## Scope Validation

- [x] Completable in one focused session: one listener, two layouts, three indicators, one component prop, three tests
- [x] Integration approach is htmx's own sanctioned hook
- [x] No architectural decision outstanding
- [x] Requirements unambiguous — every site enumerated with file and line
- [x] Rollback is a single revert

---

## Completion Notes

Finished 26 December 2026.

- **Token:** `resources/js/htmx-csrf.js` adds `X-CSRF-TOKEN` to every htmx request. It reads the meta tag each time and sets only that one header. `hx-headers` is gone from both layouts.
- **Loading indicator:** v1 Expenses, v2 Expenses and v2 Feed have `hx-indicator` on each link and form that sends a request.
- **Tests:** `HtmxCsrfHeaderTest` (delete with the token only in the header works, without a token it gets 419) and `htmx-csrf.test.js` (other headers survive, both event shapes).
- **Browser:** the checks in Stories 6 and 7 record that the header is sent with every save and delete, in v1 and v2.
