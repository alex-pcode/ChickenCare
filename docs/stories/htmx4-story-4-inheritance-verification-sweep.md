# Story: htmx 4 Migration - Inheritance Verification Sweep & Regression Guard

**Epic:** `docs/stories/htmx4-migration-epic.md` — Story 4 of 7 (Phase A)
**Status:** Done, 26 December 2026 (commit `6c947a3`)
**Ships on:** htmx 2.0.8 (verification + test-only — no production behaviour change)

## User Story

As a developer,
I want proof that no `hx-*` attribute in the application relies on implicit inheritance, plus a test that fails if one is reintroduced,
So that htmx 4's explicit-inheritance model is a non-event rather than a hunt for silent breakage.

---

## Why This Story Exists (and why it is one story, not five)

The epic originally scoped five feature-area sweep stories on the assumption that a large share of the 245 `hx-*` attributes across 56 views were inherited from container elements.

**The audit disproved that.** Sampling four unrelated high-density files — `batches/partials/batches-table.blade.php`, `expenses/partials/records-table.blade.php`, `savings/partials/custom-period.blade.php`, `crm/partials/tab-reports-overview.blade.php` — found that **every** requesting element declares its own `hx-target` and `hx-swap`. The codebase was written in a repeat-per-element style. A targeted grep for the attributes most likely to be inherited (`hx-headers`, `hx-confirm`, `hx-indicator`, `hx-boost`, `hx-sync`) returned only 15 occurrences application-wide, of which exactly **three** were genuine inheritance.

The re-audit of 2026-12-26 confirmed this for `hx-target` and `hx-swap`, in v1 and v2, but found more cases of the other attributes. The current list:

| Site | Disposition |
|---|---|
| `layouts/app.blade.php:45`, `v2/layouts/app.blade.php:45` — `hx-headers` (CSRF) | fixed in **Story 3** |
| `expenses/index.blade.php:92`, `v2/expenses/index.blade.php:50`, `v2/feed/index.blade.php:156` — `hx-indicator` | fixed in **Story 3** |
| `batches/partials/batches-table.blade.php:27`, `v2/batches/partials/batches-table.blade.php:8` — `hx-sync="this:replace"`, inherited by the sort and page links inside | fixed **here** (AC 13) |
| `layouts/app.blade.php:44`, `v2/layouts/app.blade.php:44` — `hx-boost` | fixed in **Story 6** (`:inherited`) |

Five stories whose acceptance criteria would each read "confirm nothing needs changing" is padding, not planning. So this is **one** story that (a) completes the verification exhaustively rather than by sampling, and (b) leaves behind a guard test so the property holds permanently.

The by-feature-area slicing decision is preserved where it still adds value: the acceptance criteria below are organized into six area checklists, each with its own regression-test target, so the verification is reviewable area by area exactly as a five-story split would have been.

---

## Story Context

**Existing System Integration:**
- Views: every file under `resources/views/` containing `hx-*` attributes — 63 for v2 and 59 for v1 on 2026-12-26
- Tests: the existing per-area Feature test suite serves as the regression net
- Technology: Laravel 13, Blade, htmx 2.0.8, PHPUnit 12
- Follows pattern: `tests/Feature/ComponentsTest.php` and `tests/Feature/LayoutTest.php` already assert rendered-markup properties — the guard test follows that shape

**Change Scope (Story 4 only):**
- Exhaustive verification that every inheritable `hx-*` attribute sits on an element that itself issues a request
- Fix `hx-sync` on the two batches tables, and any straggler found
- Add a programmatic guard test pinning the inheritance allowlist

**Out of Scope:**
- The inheritance sites assigned to Stories 3 and 6
- Inline `hx-on::` event bindings (Story 2 catalogues them; Story 6 renames them)
- Any restructuring, deduplication, or refactoring of `hx-*` attributes for tidiness — this story changes nothing that is already correct

---

## Acceptance Criteria

### Functional Requirements

1. **Exhaustive verification.** For every file in the area checklists below, confirm that each occurrence of an inheritable attribute (`hx-target`, `hx-swap`, `hx-headers`, `hx-confirm`, `hx-indicator`, `hx-vals`, `hx-include`, `hx-sync`, `hx-select`, `hx-push-url`, `hx-encoding`, `hx-disable`) sits on an element that **also** carries a request verb (`hx-get`, `hx-post`, `hx-put`, `hx-patch`, `hx-delete`) or `hx-trigger` with an explicit verb elsewhere on the same element.
   - Any attribute failing that check is **de-inherited** by moving it onto the descendant element(s) that issue the request
   - Any attribute that is genuinely dead (inherited by nothing) is **deleted**, with the removal noted
   - Expected outcome based on the audit: **no stragglers beyond the table above**. That is a valid, complete result — do not manufacture changes.

2. **Guard test.** New `tests/Feature/HtmxInheritanceGuardTest.php` that scans all Blade files under `resources/views/` and asserts the set of elements carrying an inheritable `hx-*` attribute **without** a co-located request verb is exactly the documented allowlist:
   ```
   resources/views/layouts/app.blade.php     =>  hx-boost
   resources/views/v2/layouts/app.blade.php  =>  hx-boost
   ```
   - The test fails with a clear message naming the offending file, line, and attribute when a new inheritance dependency is introduced
   - The allowlist lives in the test as a named constant with a comment pointing at Story 6 and the epic
   - A regex/line-based scan is acceptable — full HTML parsing is not required. Document the heuristic's known limitation: it inspects a single element's attribute block, so an attribute split across many lines must be handled (all four sampled files use multi-line attribute blocks, so this is a real requirement, not a theoretical one).
   - **v2 components:** `<x-v2.table.th hx-target=…>` and `<x-v2.button hx-get=…>` pass their attributes to the element inside, and `x-v2.table.th` adds the `hx-get` itself. Some views build attributes in PHP arrays (`eggs/v2/board.blade.php:12-18`, `x-v2.pagination`). List these as known exceptions, or check the rendered HTML instead.
   - **Blind spot:** an element with its own verb can still pass an attribute down to requesting elements inside it. That is how `hx-sync` was missed. The test must also flag `hx-sync`, `hx-headers`, `hx-indicator`, `hx-confirm`, `hx-vals` and `hx-include` on an element that contains other requesting elements.

3. **Documented result.** The verification outcome recorded in this story file's Completion Notes: per area, the number of files checked, occurrences checked, and stragglers found/fixed.

### Area Checklists

Each area is verified independently and signed off against its named regression tests.

#### 4. Area A — Eggs & Dashboard
Files: `eggs/index.blade.php` (11), `eggs/partials/{entry-row (3), edit-form (5), stats (1), stats-refresh (1), backfill-modal (2), delete-confirm-modal (2), duplicate-confirm (3)}`, `dashboard/index.blade.php`, `dashboard/partials/welcome-header.blade.php`
- [x] All occurrences verified self-declared
- [x] Regression: `php artisan test --compact --filter=EggEntry` and `--filter=Dashboard` green

#### 5. Area B — Expenses & Feed
Files: `expenses/index.blade.php` (4), `expenses/partials/{records-table (12), entry-row (3), edit-form (5), category-summary (2), category-items (6), cost-per-egg-card (2), delete-confirm-modal (2)}`, `feed/index.blade.php` (3), `feed/partials/{records-table (12), entry-row (5), edit-form (5), delete-confirm-modal (2)}`
- [x] All occurrences verified self-declared
- [x] Note: `expenses/index.blade.php:92` `hx-indicator` is Story 3's fix — confirm it landed, do not re-fix
- [x] Regression: `--filter=Expense` and `--filter=FeedInventory` green

#### 6. Area C — Batches & Flock
Files: `batches/show.blade.php` (7), `batches/create.blade.php` (1), `batches/partials/{batches-table (11), deaths-history-table (8), event-row (5), death-row (5), event-form (4), death-form (4), deaths-form (3), deaths-section (1), composition-modal (2), laying-date-modal (2)}`, `flock/partials/{event-form (4), event-actions (5)}`
- [x] All occurrences verified self-declared
- [x] `batches-table.blade.php:27` `hx-sync` fixed (AC 13)
- [x] Regression: `--filter=FlockBatch`, `--filter=BatchEvent`, `--filter=DeathRecord`, `--filter=FlockEvent`, `--filter=Viability` green

#### 7. Area D — CRM, Customers & Sales
Files: `crm/index.blade.php` (3), `crm/reports.blade.php` (6), `crm/partials/{tab-reports-overview (9), tab-reports-customer (6), tab-reports (6), customers-table (4), tab-customers}`, `customers/index.blade.php` (8), `customers/partials/{entry-row (5), edit-form (5)}`, `sales/index.blade.php` (2), `sales/reports.blade.php` (3), `sales/partials/{entry-row (7), edit-form (5)}`
- [x] All occurrences verified self-declared
- [x] Verify both manual `HX-Target` override sites (`tab-reports-overview:12`, `tab-reports-customer:6`) sit with their `hx-get` — these interact with Story 1 and Story 3
- [x] Regression: `--filter=Crm`, `--filter=Customer`, `--filter=Sale` green

#### 8. Area E — Savings, Account & Shared Components
Files: `savings/partials/{custom-period (8), financial-summary (4), hero (2), preferences (1)}`, `account/index.blade.php` (3), `account/partials/{tab-profile (3), tab-farm (4), tab-billing}`, `components/forms/submit-button.blade.php`, `components/modals/confirm-delete.blade.php` (2), `components/ui/empty-state.blade.php` (1), `layouts/app.blade.php` (2)
- [x] All occurrences verified self-declared
- [x] `layouts/app.blade.php`: confirm `hx-headers` was removed by Story 3 and `hx-boost` remains as its only allowlist entry
- [x] Shared components are consumed by every other area — verify last
- [x] Regression: `--filter=Savings`, `--filter=Account`, `--filter=Components`, `--filter=Layout` green

### Quality Requirements

9. Guard test passes and demonstrably fails when a test-only inheritance dependency is temporarily introduced (verify the test actually detects, then revert the probe)
10. Full suite green: `php artisan test --compact`
11. `vendor/bin/pint --dirty --format agent` clean
12. Apart from AC 13, **no production file is modified** unless a straggler is found — the deliverable is the guard test plus the recorded verification
13. **`hx-sync` on the batches tables.** Today a sort click replaces a list refresh already in progress, and the other way round. On htmx 4 the links stop inheriting this and fall back to the default queue. Put `hx-sync="#batches-list-region:replace"` on the sort and page links, and check in a browser that quick repeated sorting still ends on the last choice.

#### 14. Area F — UI v2
Files: everything with `hx-*` under `resources/views/v2/`, `resources/views/components/v2/`, `resources/views/eggs/v2/` and `resources/views/dashboard/v2/`. List them with `grep -rlE 'hx-[a-z]'` rather than from a fixed list, since v2 is still changing.
- [x] All occurrences verified self-declared, on the rendered HTML where a component adds the attributes
- [x] `v2/layouts/app.blade.php`: `hx-headers` gone, `hx-boost` the only allowlist entry
- [x] Regression: `--filter=UiV2`, `--filter=EggsV2`, `--filter=UiVersion` green

If v1 is retired first, Areas A to E shrink to the shared components, and this area is the main one.

---

## Technical Notes

- **Integration Approach:** verification-first. The guard test is the only artifact expected to persist, converting a one-time audit into an invariant.
- **Existing Pattern Reference:** `tests/Feature/LayoutTest.php`, `tests/Feature/ComponentsTest.php` (rendered-markup assertions).
- **Why a guard test rather than trusting `upgrade-check`:** `npx htmx.org@4 upgrade-check` runs once in Story 6 against a checkout. The guard test runs on every CI run forever, which is what actually prevents a future story from reintroducing `<div hx-target>` wrapping.
- **`upgrade-check` is noisy here.** On 2026-12-26 it gave 30 inheritance warnings. Most were false alarms, because the inner element has its own `hx-target` and `hx-swap`. It can't see attributes added by Blade components.
- **Attribute counts** in the checklists are from the audit grep of 2026-07-27 and are indicative for sizing — treat the file list as authoritative, not the numbers.
- **Key Constraints:**
  - Do not "tidy" correct attributes. A story that touches 56 views to no functional end is unreviewable and all downside.
  - Do not use `:inherited` anywhere (epic Resolved Decision 4)
  - Multi-line attribute blocks are the norm in this codebase — the guard heuristic must handle them (AC 2)

**Depends on:** Story 3 (so the two fixed inheritance sites are already resolved and the allowlist is accurate)

---

## Definition of Done

- [x] All six area checklists signed off with per-area regression tests green
- [x] `tests/Feature/HtmxInheritanceGuardTest.php` added and passing
- [x] Guard test proven to detect a deliberately introduced violation
- [x] Verification result recorded in Completion Notes (files, occurrences, stragglers per area)
- [x] `php artisan test --compact`: no new failures (only the 26 failures known from before the migration)
- [x] `vendor/bin/pint --dirty --format agent` clean

---

## Risk and Compatibility

**Primary Risk:** the guard test's regex heuristic produces false negatives (missing a real inheritance dependency) because an attribute sits far from its element's opening tag.

**Mitigation:** AC 2 requires multi-line attribute-block handling and documenting the heuristic's limits. Story 6's `upgrade-check` run is the independent backstop.

**Secondary Risk:** scope creep into refactoring the 245 correct attributes.

**Mitigation:** AC 12 limits production changes to AC 13 and real stragglers.

**Rollback:** the guard test can be deleted with no production impact. If stragglers were fixed, each is an independent single-file revert.

**Compatibility Verification:**
- [x] No HTTP contract change
- [x] No database changes
- [x] No UI changes expected
- [x] Performance impact nil

---

## Scope Validation

- [x] Completable in one focused session: six area passes and one guard test
- [x] No design or architecture work required
- [x] Success criteria testable
- [x] Rollback trivial

---

## Completion Notes

Verified 26 December 2026. "Files" are Blade files with any `hx-` attribute, "occurrences" the inheritable attributes in them (the AC 1 list plus `hx-boost` and `hx-disabled-elt`), both counted after the fixes. A straggler is one element that others relied on.

| Area | Files checked | Occurrences checked | Stragglers found | Stragglers fixed |
|---|---|---|---|---|
| A — Eggs & Dashboard | 8 | 21 | 0 | 0 |
| B — Expenses & Feed | 13 | 70 | 0 | 0 |
| C — Batches & Flock (v1) | 14 | 64 | 3 | 3 |
| D — CRM, Customers & Sales | 13 | 72 | 2 | 2 |
| E — Savings, Account & Shared | 12 | 34 | 0 | 0 |
| F — UI v2 | 61 | 230 | 1 | 1 |

`hx-sync` on the sort and page links (AC 13) is a known case and not counted.

Stragglers:

- **C:** the v1 batch list pager was a plain boosted link that inherited the region's `hx-target`, `hx-swap` and `hx-sync`. Its `HX-Boosted` header made the controller answer with the whole page, to be swapped into the list (read from the code, not seen in a browser). It now requests the list itself.
- **C:** the v1 death history pager inherited `hx-target` and `hx-swap`. On htmx 4 it would have opened the bare table as a page.
- **C** (v1) and **F** (v2): the laying date button in a batch row inherited `hx-sync`. It now carries it.
- **D:** the two v1 CRM report wrappers passed their `HX-Target` override to the inputs inside. The inputs now carry it.

Guard (`tests/Feature/HtmxInheritanceGuardTest.php`):

- Links and forms picked up by `hx-boost` count as making their own request.
- A link with `hx-target="body"` may inherit `hx-sync`: it leaves the page (the empty states inside the batch list).
- An element containing requesting elements is flagged for every inheritable attribute, not only the six in AC 2.
- Seven views with `hx-` attributes are included by nothing and are only checked as source: `savings/partials/preferences`, `crm/partials/tab-reports`, `components/modals/confirm-delete`, and `batches/partials/{event-row,death-row}` in both versions.

Quick repeated sorting (AC 13) was checked in a browser with Story 7: on the batch list the last click wins, in v1 and v2, as on htmx 2.
