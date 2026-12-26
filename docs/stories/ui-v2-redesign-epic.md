# Epic: UI v2 across the whole app

## Goal

Give every remaining page the look of dashboard v2 and eggs v2. Same pages, same menu, same logic.

## Rules

1. **Menu stays the same**: same items, names, order and icons, on the sidebar and the phone dock.
2. **Logic stays the same**: no changes to controllers, services, validation, routes or the database.
3. **Content stays the same**: every figure, chart, field, table and action on the old page is on the new one, including all of Reports. "See Premium" stays as it is.
4. **Old pages stay**: no old view, style or test is deleted.
5. **Every page keeps its own illustration and its animation.**

## Illustrations

| Page | Image | Movement to keep |
|---|---|---|
| Dashboard | `cute-chicken-waving-.webp` | The waving animation: after login, then at most every 6 hours, otherwise the still image. Already in v2. |
| Eggs | `hen-on-eggs.webp` | Hops when eggs are saved. Already in v2. |
| My Flock | `chickens-on-a-farm.webp` | Entrance |
| Batches | `flock-batches-icon.webp` | Entrance |
| CRM | `cute-chicken-business.webp` | Entrance |
| Expenses | `chicken-coin.webp` | Entrance and wobble |
| Feed | `cute-chicken-having-dinner.webp` | Entrance and bob |
| Savings | `cute-chicken-pecking-a-calculator.webp` | Entrance |
| Viability | `cute-chickens-discussing.webp` | Entrance and gentle rock |
| Login | `cute chicken sign in icon.webp` | – |
| Register | `cute chicken register icon.webp` | – |

Each image sits in the violet panel at the top of its page, as the waving hen does on dashboard v2. Movement is off for people who have reduced motion turned on. Pages without an illustration today stay without one.

## The v2 look

Taken from the existing v2 pages.

| Today | V2 |
|---|---|
| Grey hero with cut-out corner and emoji badge | Violet panel: illustration, the same status text, key figures in the darker band |
| Neumorphic and glass cards | Flat cards, large rounded corners, white or deep violet |
| Shiny gradient button | Yolk yellow pill with a solid lower edge, for the page's main action |
| Other buttons | Quiet pill or underlined link |
| Sunken form fields | Clear bordered fields, 44px or taller |
| Stat cards with emoji | Large number with its label; related figures share one card |
| Comparison card | Two numbers with an arrow and a green or red change pill |
| Tables with green sort links | Plain rows with thin dividers, violet links; on phones a compact row instead of a stacked card |
| Boxed zigzag timeline | Same events, same order, in v2 cards |
| Chart.js in mixed colours | Same charts and data in v2 colours: violet, yolk, amber |
| Pop-up dialogs | Same dialogs, v2 card and buttons |
| Grey page background | Violet-tinted background from homepage v2, light and dark |

## How old and new live side by side

The old pages return small pieces of HTML after each save, sort or edit. If only the full page had a v2 version, those pieces would come back in the old style. So:

- New views go in `resources/views/v2/`, mirroring the old paths, for example `v2/expenses/index.blade.php`.
- A small middleware checks a "use v2" cookie, set by visiting any page with `?ui=v2` and cleared with `?ui=v1`. When it's on, Laravel looks in `views/v2` first and falls back to the old view.
- Controllers keep calling `view('expenses.index')` and get the right version, including after htmx updates. URLs and routes don't change.
- Dashboard and Eggs v2 already have their own URLs. With v2 on, the menu links to those.
- V1 stays the default until you decide to switch. Switching is one setting, and so is going back.

New styles are scoped to v2 so they can't change an old page.

**Check early:** the browser and service worker briefly cache pages, so changing the switch must not show a mix of old and new.

## Phases

| Phase | Work | Size |
|---|---|---|
| **0. Setup** | Commit the current v2 work, which is all uncommitted. Add the v1/v2 switch. | S |
| **1. Shared parts** | One set of v2 colours; panel, buttons, fields, figures, comparison, table, dialog, chart colours; sidebar, top bar and dock; loading skeletons | L |
| **2. Expenses** | The pilot. It has nearly every part: hero, form, comparison, chart, categories, table, dialog. | M |
| **3. Feed** | Mostly the same parts as Expenses | M |
| **4. CRM** | Sales form, customers, both Reports views with all their panels | L |
| **5. My Flock and Batches** | Overview, events, timeline; batch list, add, edit, batch page, losses | L |
| **6. Savings and Viability** | Figures and lifetime impact; the full calculator | M |
| **7. Account and the rest** | Account tabs, import, sign-in pages, offline, premium message, standalone Sales and Customers pages, `/costs`, privacy | M |
| **8. Switch over** | Review everything with v2 on, then make it the default when you say so | S |

Homepage v2 is already built. Its app screenshots need retaking after phase 6.

### Phase 1 notes

- The v2 colours are defined separately in `_dashboard-v2.scss`, `_eggs-v2.scss` and `_landing-v2.scss`. Move them to one place, with no visible change to those pages.
- The sidebar keeps all its items but gets tighter rows: today Savings is cut off and Viability is hidden on a 900px tall screen.

## Steps for each page

1. List every figure, field, action and state on the old page. This is the checklist for the new one.
2. For Expenses, make a mockup in light and dark, desktop and phone, **for your approval**. Later pages reuse that pattern and get a mockup only where the layout is new: Reports, batch page, Viability.
3. Build the v2 views, keeping the form fields, element ids and htmx targets the logic relies on.
4. Compare old and new with the same account: same figures, same actions, same result after saving.
5. You review it with `?ui=v2`.

**Done means:** everything on the checklist is there; the illustration is there and moves as before; it works at 360px and 1440px, in light and dark, in English and Serbian, and by keyboard; saving offline still works where it did; existing tests pass unchanged, and new tests cover the v2 views.

## Outside this plan

Found while reviewing. These need logic or content changes, so the redesign leaves them alone:

| Problem | Where |
|---|---|
| Sales recorded in CRM are always saved as unpaid, and the page that can mark them paid isn't in the menu | `crm/partials/tab-quick-sale.blade.php`, `SaleController::store` |
| My Flock shows "0 batches laying" beside 42 laying birds | `FlockBatchStatsService.php:14` |
| Reports labels a total of several months as "this month" (755 eggs, really 649) | `CrmReportsService.php:206` |
| Batch, sales and import pages have English text that isn't translated | Those views |

Two more are in the old views themselves, so the v2 versions will simply be written correctly: negative batch age (`batches/show.blade.php:71`, `:96`) and the feed chart that fails to load (`feed/index.blade.php:138`, `:185`).

The htmx 4 epic needs a new audit afterwards: it says `hx-disabled-elt` isn't used, and v2 uses it.
