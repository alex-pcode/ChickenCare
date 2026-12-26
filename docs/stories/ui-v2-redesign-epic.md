# Epic: UI v2 across the whole app

## Goal

Give every remaining page the look of dashboard v2 and eggs v2. Same pages, same menu, same logic.

## Status (26 December 2026)

**Phases 0 to 7 are built and committed** on `ui-ux-and-features`, not pushed. **V2 is the default since 26 December 2026**, homepage included. The old design is kept as a draft: nothing is deleted and nothing links to it. Add `?ui=v1` to any address to see it, `?ui=v2` to come back. To put everyone back on it, set `APP_UI_VERSION=v1` in `.env` and run `php artisan config:cache`. **Phase 8:** all steps are done except step 4, which was skipped. The work of this phase is not committed. A few checks from step 3 need a real device or account.

### To do in phase 8

1. ~~Fix the two saves that still land on old pages with v2 on: signing in, and importing past eggs.~~ Done, and checked in the browser together with registering. With v2 on, `/app` and `/app/eggs` now show the v2 pages at the same address, so this also covers registering, Google and Facebook sign-in, the premium redirect, the homepage links and opening the installed app.
2. ~~Go through every page with v2 on.~~ Done in Chrome on a throwaway copy with test data: the app pages in English and Serbian, light and dark, from 360px up; the signed-out pages, and an empty and a free account, in English only. Adding, editing, deleting and sorting were used on the real buttons. Not tried: uploading an import file and custom dates on Savings. Fixed along the way: two English texts on Serbian pages (the empty choice in lists, and sales without a customer in Reports), and a minus sign split from its amount on Savings on phones.
3. ~~Test what hasn't been tested.~~ Done on a throwaway copy with a production build: saving offline, switching versions with the service worker running (both ways, and when v2 becomes the default), the app's update message, 25 pages in Firefox, Safari's engine (WebKit) and Chrome, iPhone and Android emulation, an automatic accessibility scan, password reset, and Google and Facebook sign-in against a stand-in for both. What was fixed is under "Changed along the way".
   **Still to try by hand:** a real iPhone (offline and the installed app, since the test version of WebKit has no working service worker), a real Android phone, a screen reader, and one sign-in with the real Google and Facebook, whose keys aren't in the local `.env`.
4. Retake the app screenshots on homepage v2. **Skipped for now**, so the homepage still shows the earlier ones.
5. ~~Make v2 the default.~~ Done.

### Waiting for your decision

| Question | Note |
|---|---|
| Fix the negative batch age on the old batch page too? | It shows "-41 weeks". V2 is right. |
| Add buttons to edit or archive a batch, and to edit or delete its events and losses? | Missing in both versions. The edit forms for events and losses exist, but nothing opens them. |
| Correct the Serbian text that lacks its accents ("Pracenje")? | Shared language files, so v1 changes too. |
| Let losses be logged offline too? | The loss form on the batch page can't be saved offline in either version. It says so and keeps what was typed. |

### Changed along the way

- **Top row:** every main page now opens with a full-width violet panel holding its main figures, like the dashboard. A change pill sits next to its number. This includes Eggs, where the calendar moved from beside the day to underneath it.
- **Account has an illustration** now, `cute chicken fixing icon.webp`. It had none.
- **Mockups:** Expenses, Viability, Reports and the batch page were all approved before they were built.
- **Two additions to the logic**, both for the top row: `FlockBatchController::index` adds up the active batches, and `EggsV2Service` returns the year's eggs.
- **Two old addresses follow the switch:** `DashboardController::index` and `EggEntryController::index` hand over to their v2 controllers when v2 is on. With v2 on, the old dashboard and eggs pages can only be seen with `?ui=v1`.
- **The homepage follows the switch too:** `LandingController::index` shows homepage v2 when v2 is on. `/v2` still works and stays out of search engines.
- **Tests of the old pages** keep running against the old design, through `APP_UI_VERSION=v1` in `phpunit.xml`. The v2 tests turn v2 on themselves.
- **Ultrawide screens:** the top bar, messages, content and first loading skeleton share one centred column, at most 1600px wide, as the dashboard already had. Before, the other pages stretched across the whole screen. The width (`100rem`) is set in four places: `v2/_shell.scss`, `v2/pages/_viability.scss`, `_dashboard-v2.scss` and `first-paint-styles.blade.php`. V1 pages still stretch.
- **Offline saves, fixed in both versions:** they are sent oldest first (in v2 a day saved twice offline could end up with the older number); an entry is kept and tried again when the server can't be reached or answers with an error, instead of being given up or sent over and over; and a slow page no longer shows "You are offline" when it has no saved copy. The service worker has a new version, so people get the "Update available" message once.
- **Quick sign-in, fixed in both versions:** signing in right after the page opened sometimes led back to the sign-in page (3 of 36 tries).
- **V2 pages show an offline save** as soon as it is sent. Before, that took a reload.
- **Safari:** the egg number was cut off, and dropdowns were grey. V2 dropdowns now have their own arrow in every browser.
- **Old bugs fixed in both versions:** negative days between purchases in the customer report, and repeated months at month end in the customer spending chart and the old dashboard's expense chart.

### Tests

The full suite has 26 failures out of about 1,300 tests (26 December 2026). All 26 were there before the redesign. Anything beyond those is new.

They are in `CrmPageTest` (12), `DeferredFeatureTranslationTest` (3), `LandingPageStoriesOneAndTwoTest` (2), and one each in `PwaFoundationTest`, `CacheHeadersTest`, `DashboardControllerTest`, `DashboardEdgeCaseTest`, `ExpenseIndexHeroTest`, `ExpenseIndexStoryOneTest`, `ExpensesTranslationTest`, `LandingPageStoriesThreeAndFourTest` and `LayoutTest`. `EggsV2Test` was the 28th: it expected no change pill anywhere on the page, but the top panel always has one. It now checks the calendar only. `PwaFoundationTest` had 2: one expected an old service worker version by name, and now checks its format. The offline queue has its own tests: `node --test resources/js/offline-queue.test.js`.

## Rules

1. **Menu stays the same**: same items, names, order and icons, on the sidebar and the phone dock.
2. **Logic stays the same**: no changes to controllers, services, validation, routes or the database. The exceptions are listed under Status.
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
| Account | `cute chicken fixing icon.webp` | Entrance (new in v2) |
| Login | `cute chicken sign in icon.webp` | – |
| Register | `cute chicken register icon.webp` | – |

Each image sits in the violet panel at the top of its page, as the waving hen does on dashboard v2. Movement is off for people who have reduced motion turned on. Pages without an illustration today stay without one, except Account.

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
- V2 is the default. Going back is one setting, `APP_UI_VERSION`.

New styles are scoped to v2 so they can't change an old page.

**Check early:** the browser and service worker briefly cache pages, so changing the switch must not show a mix of old and new.

## Phases

| Phase | Work | Size | Status |
|---|---|---|---|
| **0. Setup** | Commit the current v2 work, which is all uncommitted. Add the v1/v2 switch. | S | Done |
| **1. Shared parts** | One set of v2 colours; panel, buttons, fields, figures, comparison, table, dialog, chart colours; sidebar, top bar and dock; loading skeletons | L | Done |
| **2. Expenses** | The pilot. It has nearly every part: hero, form, comparison, chart, categories, table, dialog. | M | Done |
| **3. Feed** | Mostly the same parts as Expenses | M | Done |
| **4. CRM** | Sales form, customers, both Reports views with all their panels | L | Done |
| **5. My Flock and Batches** | Overview, events, timeline; batch list, add, edit, batch page, losses | L | Done |
| **6. Savings and Viability** | Figures and lifetime impact; the full calculator | M | Done |
| **7. Account and the rest** | Account tabs, import, sign-in pages, offline, premium message, standalone Sales and Customers pages, `/costs`, privacy | M | Done |
| **8. Switch over** | Review everything with v2 on, then make it the default when you say so | S | Done, except the screenshots |

Homepage v2 is built and live at `/`. Its app screenshots still need retaking.

### Phase 1 notes

- The v2 colours are defined separately in `_dashboard-v2.scss`, `_eggs-v2.scss` and `_landing-v2.scss`. Move them to one place, with no visible change to those pages.
- The sidebar keeps all its items but gets tighter rows: today Savings is cut off and Viability is hidden on a 900px tall screen.

## Steps for each page

1. List every figure, field, action and state on the old page. This is the checklist for the new one.
2. For Expenses, make a mockup in light and dark, desktop and phone, **for your approval**. Later pages reuse that pattern and get a mockup only where the layout is new: Reports, batch page, Viability.
3. Build the v2 views, keeping the form fields, element ids and htmx targets the logic relies on.
4. Compare old and new with the same account: same figures, same actions, same result after saving.
5. You review it with `?ui=v2`.

**Done means:** everything on the checklist is there; the illustration is there and moves as before; it works at 360px, 1440px and 3440px, in light and dark, in English and Serbian, and by keyboard; saving offline still works where it did; existing tests pass unchanged, and new tests cover the v2 views.

## Outside this plan

Found while reviewing. These need logic or content changes, so the redesign leaves them alone:

| Problem | Where |
|---|---|
| Sales recorded in CRM are always saved as unpaid, and the page that can mark them paid isn't in the menu | `crm/partials/tab-quick-sale.blade.php`, `SaleController::store` |
| My Flock shows "0 batches laying" beside 42 laying birds | `FlockBatchStatsService.php:14` |
| Reports labels a total of several months as "this month" (755 eggs, really 649) | `CrmReportsService.php:206` |
| Batch, sales and import pages have English text that isn't translated | The old views; the v2 pages are translated, but some messages from the services are still English |
| Hens can differ between two pages: Batches counts brooding hens, My Flock leaves them out | `FlockBatchController::index`, My Flock overview |
| Logging a loss lowers only the bird total, and saving the composition afterwards brings those birds back | Batch losses and composition |
| Viability shows "Never" as the payback when the cost is $0, and ignores the saved egg price | Viability calculator |
| The first expense, sale or customer can't be added on an empty account | The old pages only |

Two more are in the old views themselves, so the v2 versions will simply be written correctly: negative batch age (`batches/show.blade.php:71`, `:96`) and the feed chart that fails to load (`feed/index.blade.php:138`, `:185`).

The htmx 4 epic needs a new audit afterwards: it says `hx-disabled-elt` isn't used, and v2 uses it.
