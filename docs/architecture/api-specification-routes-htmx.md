# API Specification (Routes + HTMX)

Since we use **Laravel + HTMX** (server-rendered), there is no traditional JSON API. Controllers return either full Blade views (standard navigation) or HTML partials (HTMX requests with `HX-Request` header).

## Route Architecture

| Group | Middleware | Routes |
|---|---|---|
| Public | — | Landing page, sign-in and registration, `/offline` |
| `/app` | `auth` | Dashboard, eggs, account, import |
| `/app` premium | `auth`, `premium` | Flock, batches, expenses, feed, CRM, customers, sales, savings, viability |

`routes/web.php` is the reference; `php artisan route:list` prints it. Dashboard v2 and Eggs v2 have endpoints of their own (`app.dashboard.v2*`, `app.eggs.v2*`). All other pages share routes and controllers between v1 and v2.

## HTMX Request/Response Contract

**What a request says**

| Header | Meaning | Read it with |
|---|---|---|
| `HX-Request` | Sent by htmx: answer with a fragment | `isHtmx()` |
| `HX-Boosted` | A link or form of the page navigation: answer with the full page | `$request->header('HX-Boosted')` |
| `HX-History-Restore-Request` | Back without a saved copy: **always answer with the full page** | `isHistoryRestore()` |
| `HX-Target` | The target as `tagName#id` (`div#crm-tab-content`) | `htmxTargetIs('crm-tab-content')`, never `===` |
| `X-CSRF-TOKEN` | Added to every htmx request by `resources/js/htmx-csrf.js` | Laravel |

The helpers are in the `HandlesHtmx` trait and are `Request` macros too.

**What an answer does**

| Answer | Result |
|---|---|
| 200 with a fragment | Swapped into the target |
| 200, empty | Removes the row (delete with `hx-swap="outerHTML swap:500ms"`) |
| `HX-Trigger` | Fires browser events, **after the swap**: `expenses:changed`, `feed:changed`, `crm:changed`, `flock:changed`, `toast:success`, `modal:close` |
| `HX-Redirect` | Opens another page |
| `HX-Retarget`, `HX-Reswap` | Puts the answer somewhere else (the egg forms: their errors and the question about a duplicate entry) |
| 422 | Messages for the form, never in the target |
| 401, 419, or a redirect to `/login` | Opens the login page |
| 403, 5xx | A toast |

Errors in detail: `error-handling-strategy.md`.

## Key HTMX Patterns

- **Attributes sit on the element that makes the request.** htmx 4 does not hand them down. The one exception is `hx-boost:inherited` on `<body>`. `HtmxInheritanceGuardTest` checks this.
- **`hx-delete` does not send the surrounding form's fields.** Add `hx-include="closest form"` if the server needs them.
- **Fields that ask again while they change** (search, dates) carry `hx-sync="this:queue last"`.
- **`htmx.ajax()` needs a `source`**, or `HX-Target` says `body` and the server answers with the whole page.
- **Scripts and views read htmx events only through the adapter**, see `frontend-architecture.md`.
