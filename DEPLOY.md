# Deployment Guide

Production: **https://chicken.gost.rs** (Plesk shared host, PaukHost), set up on 2026-12-27. It deploys the `main` branch in Manual mode: a push changes nothing until you pull and deploy in Plesk.

- Setting up a site: [Adding the site to Plesk](#adding-the-site-to-plesk-new-domain-or-subdomain)
- Updating it: [Later deploys](#later-deploys)

The other sections were written for the earlier host, `koke.svetpiva.rs`, which did not respond on 2026-12-27. Where they mention that hostname, its paths, auto-pull from `main` or automatic deploy actions, the two sections above apply instead.

Server path: `/var/www/vhosts/budipobednik.rs/chicken.gost.rs/`
PHP CLI: use the Artisan and Composer tabs in Laravel Toolkit, which run the site's PHP 8.3. `php` is not available to Git deploy actions.

---

## Standard deploy (earlier koke.svetpiva.rs setup)

```
git add .
git commit -m "..."
git push
```

Plesk auto-pulls from `main` (or click **Websites & Domains → koke.svetpiva.rs → Git → Pull Updates**).

Plesk's Additional Deploy Actions auto-run:

```
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
```

Done.

---

## Frontend changes (JS / Vue / CSS / Tailwind)

`public/build/` is gitignored, so rebuild locally and upload.

```
pnpm run build
```

Upload `public/build/` via Plesk File Manager to:
```
koke.svetpiva.rs/public/build/
```
Overwrite existing files.

### htmx 4: views and assets go out together

The views use htmx 4's event names and attributes, and the built JavaScript contains htmx 4. Deploy both in one step: pull the code, then upload the new `public/build/` straight away (run `pnpm install` first, so the build picks up htmx 4). With only one of the two in place, saves stop showing as saved and every link reloads the whole page. To roll back, revert both.

A browser tab left open over the deploy keeps the old script until it reloads; the service worker offers the reload.

---

## Combined changes (PHP + frontend in one feature)

Many features touch **both** PHP and the JS/SCSS bundle (e.g. a middleware change plus an `app.js` change). These have two independent deploy halves and the feature is **not live until both land**:

1. **PHP + committed assets** → reach the server only via the `main` git pull. This includes `app/`, `routes/`, `lang/`, Blade, and committed `public/` files such as `public/images/*`. **If your commits are on a feature branch, merge to `main` first** — Plesk pulls `main`, not the branch (this is the usual reason a "deployed" change doesn't show up).
2. **`public/build/`** (gitignored) → `pnpm run build` + manual File Manager upload.

After the `main` pull, confirm state with `php artisan about` (Environment, cached config/routes/views, drivers).

---

## Redis (production sessions + cache)

Production runs **sessions and cache on Redis**, not the database. The DB is remote (`DB_HOST=db2.paukhost.com`), so database-backed sessions cost a network round trip per request; Redis (`127.0.0.1:6379`, local) replaces those with in-memory hits.

Production `.env`:

```env
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null
SESSION_DRIVER=redis
CACHE_STORE=redis
```

- After editing `.env`, run `php artisan config:cache` (config is cached, so `.env` edits are otherwise ignored).
- `phpredis` is the PHP extension (enabled in Plesk PHP settings); no `predis` Composer package needed.
- Switching the session driver logs out existing sessions once (everyone re-logs in).
- If a shared Redis instance evicts keys (`allkeys-lru`) and causes random logouts, fall back to `SESSION_DRIVER=file` (still avoids the remote-DB hop) and keep Redis only for `CACHE_STORE`.

---

## Diagnostics

Run via the Laravel Toolkit (PHP 8.3):

- **`php artisan redis:check`** (`--host`/`--port` to override `127.0.0.1:6379`) — reports whether the `phpredis` extension and `predis` package are present and whether it can connect + PING Redis. On success it prints the `.env` lines to enable Redis.
- **`Server-Timing` header** — every web response carries `Server-Timing: app;desc="PHP wall time";dur=<ms>` (from the `ServerTiming` middleware). In the browser, `TTFB − app;dur` ≈ network latency, so you can tell server-processing time apart from network. Baseline after the Redis switch: PHP wall time ~120–140ms, dominated by the remote-MySQL page queries.

---

## Static asset cache headers

Static-file browser cache headers are owned by Apache via `public/.htaccess`, not by Laravel middleware.

- Hashed Vite assets under `/build/assets/*` use `Cache-Control: public, max-age=31536000, immutable`.
- Unhashed public media under `/images/*`, `/screenshots/*`, and `/fonts/*` use `Cache-Control: public, max-age=3600, must-revalidate`.
- Root unhashed files `favicon.ico` and `robots.txt` use `Cache-Control: public, max-age=300, must-revalidate`.

The immutable policy is only safe for content-hashed files. When Vite output changes, the filename changes too, so a one-year TTL does not risk serving stale assets after deploys.

The repo still contains duplicate font files under `public/fonts/` in addition to Vite-emitted hashed fonts under `/build/assets/*`. Keep the conservative `/fonts/*` rule in place until that duplicate public path is confirmed unused or removed.

**Dynamic page responses** are owned by `SetDynamicResponseCacheHeaders`, not Apache. They are `private, no-store` — **except boosted GET navigations** (htmx `HX-Boosted: true`), which get `private, max-age=5` + `Vary: HX-Request` so the intent-based link prefetch (`window.ChickenCare.prefetch` in `app.js`) can serve the next navigation from the browser cache. The 5s window only spans hover→click; direct (non-boosted) loads and non-boosted partials stay `no-store`. See `docs/architecture/security-and-performance.md` for the full prefetch design.

Validate `/build/assets/*` cache headers in a built environment that serves the real files through Apache/Plesk. Responses from the Vite dev server on `:5173` do not prove the production cache policy.

---

## PWA deployment constraints

ChickenCare's PWA layer assumes root hosting.

- Host the app at a domain or subdomain root such as `https://koke.svetpiva.rs/`.
- Do not deploy ChickenCare under a subdirectory path such as `/chickencare/`.
- `manifest.webmanifest` uses `start_url=/app` and `scope=/`, and `sw.js` is served from `/sw.js` with the default root scope.

Production is currently visible through an nginx front end on Plesk.

- `curl -I` on 2026-04-26 returned `Server: nginx` for the production host.
- Treat the deployment mode as `nginx -> Apache/PHP` unless Plesk is reconfigured.
- If nginx rules are customized in Plesk, they must preserve the `Cache-Control` header on `/sw.js` and must not strip a future `Service-Worker-Allowed` header.

`Service-Worker-Allowed` is a future-only escape hatch.

- Do not enable it by default.
- Only add it if a future deployment deliberately moves the worker away from `/sw.js` and still needs scope `/`.

Reference Apache snippet for that future-only case:

```apache
<Files "sw.js">
    Header set Service-Worker-Allowed "/"
</Files>
```

---

## PWA release checklist

Run these steps for every PWA-affecting release.

1. Update `public/sw.js` and bump `SW_VERSION` whenever service-worker behavior changes.
2. Run `C:\php83\php.exe artisan test --compact --filter=Pwa`.
3. Run `node --test resources/js/offline-queue.test.js`.
4. Run `pnpm run build` and upload the refreshed `public/build/` directory.
5. Deploy `public/sw.js`, `public/manifest.webmanifest`, `public/images/pwa/*`, and any updated public fonts.
6. Verify `/offline` responds on the deployed host before closing the release.

---

## PWA verification checklist

Run these checks after each deploy.

### Static delivery checks

```powershell
curl -I https://koke.svetpiva.rs/sw.js
curl -I https://koke.svetpiva.rs/manifest.webmanifest
curl -I https://koke.svetpiva.rs/images/pwa/apple-touch-icon.png
curl -I https://koke.svetpiva.rs/offline
```

Expected results:

- `/sw.js` returns `200`, `Content-Type: application/javascript`, and `Cache-Control: no-cache, no-store, must-revalidate`.
- `/manifest.webmanifest` returns `200` and `Content-Type: application/manifest+json`.
- `/images/pwa/apple-touch-icon.png` returns `200` and stays on the unhashed public-media cache policy.
- `/offline` returns `200` from Laravel and renders the controlled offline fallback page.

### Browser checks

Use Chrome DevTools or the Chrome DevTools CLI on a built environment served from the real app origin.

- Confirm `navigator.serviceWorker.getRegistration()` resolves with scope `/` and an activated worker.
- Confirm the manifest link resolves to `/manifest.webmanifest` with no scope or MIME warnings.
- Visit a previously loaded `/app/*` page offline and confirm the last-seen HTML renders instead of the browser's default offline error.
- Visit a never-before-loaded `/app/*` route offline and confirm the controlled offline page renders.
- Submit an allowlisted create form offline, confirm the UI resets immediately, then bring the browser back online and confirm the queue drains.
- Force a non-retryable replay failure and confirm the item appears under `Account Settings -> Offline sync review`.

### Current evidence

Local verification completed on 2026-04-26 against `http://127.0.0.1:8000`:

- Service worker state: controlled page, activated worker, scope `http://127.0.0.1:8000/`, manifest href `/manifest.webmanifest`.
- Offline read: a previously visited `/app/eggs` page reloaded offline from cache, and a never-visited `/app/import` route fell back to the controlled offline page.
- Offline write: an egg entry queued offline, replayed successfully on reconnect, and a duplicate egg entry moved into the account review bucket instead of disappearing.

Current production observation on 2026-04-26 before deployment:

- `https://koke.svetpiva.rs/sw.js` returned `404 Not Found` with `Server: nginx`.
- `https://koke.svetpiva.rs/manifest.webmanifest` returned `404 Not Found` with `Server: nginx`.
- `https://koke.svetpiva.rs/images/pwa/apple-touch-icon.png` returned `404 Not Found` with `Server: nginx`.

Treat those 404s as a deployment-gap signal and rerun the checklist immediately after the next production deploy.

---

## Lighthouse evidence

Saved local Lighthouse artifacts:

- `public/screenshots/pwa-lighthouse/report.html`
- `public/screenshots/pwa-lighthouse/report.json`

Captured on 2026-04-26 against `http://127.0.0.1:8000/app` in an authenticated Chrome DevTools CLI session after a production build.

- Accessibility: `96`
- Best Practices: `100`
- SEO: `91`
- Audit summary: `45 passed`, `3 failed`

The current Chrome DevTools CLI Lighthouse schema did not emit a dedicated PWA category in this run, so pair the saved report with the browser verification checklist above when reviewing installability, offline fallback, and service-worker scope.

---

## PWA rollback

If a production incident requires disabling the PWA layer quickly, use this rollback order:

1. Remove or comment the manifest and `apple-touch-icon` tags from `resources/views/layouts/app.blade.php` and `resources/views/layouts/guest.blade.php`.
2. Disable `window.ChickenCare.pwa.initialize()` in `resources/js/app.js` so new sessions stop registering the worker.
3. Deploy the updated app bundle and Blade templates.
4. In an affected browser session, run:

```js
navigator.serviceWorker.getRegistrations().then((registrations) => Promise.all(registrations.map((registration) => registration.unregister())));
```

5. Reload the page once to return to the non-PWA baseline.

This rollback leaves the core Laravel application intact while removing manifest wiring and service-worker behavior.

---

## New Composer package

After `git pull` on server, run via Laravel Toolkit UI (PHP 8.3):

```
composer install --no-dev --optimize-autoloader
```

---

## Adding the site to Plesk (new domain or subdomain)

Written from the `chicken.gost.rs` setup on 2026-12-27. Replace `SITE` with the full hostname, e.g. `chicken.gost.rs`.

Keep the order. The document root must point at `public/` before `.env` is uploaded, otherwise `.env` sits in a public folder.

### 1. Prepare locally

```powershell
pnpm install
pnpm run build
C:\php83\php.exe artisan key:generate --show
py -c "import shutil; shutil.make_archive('build','zip','public','build')"
```

- `key:generate --show` only prints a key. Use it for `APP_KEY` in step 7.
- Make the zip with the `py` command. `Compress-Archive` in Windows PowerShell 5.1 writes backslash paths, which can break when extracted on Linux.
- Push the branch you want to deploy.

### 2. Subdomain and database

1. **Websites & Domains → Add Subdomain** (skip if it exists).
2. **Databases → Add Database**: new name, new user, generated password. Note all three for step 7.
   - The server is `db2.paukhost.com:3306`, not `localhost`.
   - Plesk adds the `budipobednik_` prefix to both names.

### 3. Code from Git

1. **SITE → Get Started → Deploy using Git** (later: **Dashboard → Git**).
2. Remote repository, URL `https://github.com/alex-pcode/ChickenCare.git`.
3. Leave **Username** and **Password** empty. The repo is public, and Chrome likes to autofill the hosting login here. Check again every time you open the repository settings.
4. Deployment mode **Manual**, deployment directory `/SITE`, post deployment actions **off** (see Troubleshooting).
5. **Create**, then pick the branch on the repository card. It starts on `main`.
6. **Deploy now**.

### 4. Document root

**Hosting & DNS → Hosting Settings → Document root**: `SITE/public`, then **Save**. Leave the system user's password field empty.

### 5. PHP 8.3

**Dashboard → PHP**: version `8.3.x`, run as **FPM application served by Apache**, then **Apply**. New subdomains start on 8.1, which is too old.

### 6. SSL

**Dashboard → SSL/TLS Certificates → More options → Install a free basic certificate provided by Let's Encrypt → Install → Get it free**. The larger offers above it are paid. It renews automatically.

### 7. `.env`

Create a file named `.env` and upload it with **Files** to `/SITE`, next to `artisan`. File Manager opens in `public/`, so go up one folder first.

```env
APP_NAME=ChickenCare
APP_ENV=production
APP_KEY=                      # from step 1
APP_DEBUG=false
APP_URL=https://SITE
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_UI_VERSION=v2

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=db2.paukhost.com
DB_PORT=3306
DB_DATABASE=                  # from step 2
DB_USERNAME=
DB_PASSWORD=

SESSION_DRIVER=file
SESSION_COOKIE=chickencare_session
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync

MAIL_MAILER=log               # emails are only logged until SMTP is set

GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
FACEBOOK_CLIENT_ID=
FACEBOOK_CLIENT_SECRET=
FACEBOOK_REDIRECT_URI="${APP_URL}/auth/facebook/callback"
```

Redis also works on this host (see the Redis section). It has no password, so files are the safer default for sessions.

### 8. Frontend assets

In **Files**, open `/SITE/public`, upload `build.zip`, choose **Extract Files**, then remove the zip. You should end up with `public/build/manifest.json`.

### 9. Composer, migrations and caches

1. **Laravel → Scan** and wait until the app is listed. It is only found once steps 3 and 4 are done.
2. **Composer** tab. Press the run arrow; Enter may do nothing:
   ```
   install --no-dev --optimize-autoloader
   ```
3. **Artisan** tab, one at a time. Check that `db:show` names the new database before you migrate:
   ```
   db:show
   migrate --force
   storage:link
   optimize
   ```

No cron job or queue worker is needed at the moment: the app has no scheduled tasks and the queue runs as `sync`.

### 10. Copy the local data (optional)

Only into a database that was just migrated and has no users. Dump inside the container, because PowerShell's `>` changes the file's encoding. `-p` asks for `DB_PASSWORD` from the local `.env`.

```powershell
docker exec -it chickencare-db mariadb-dump -uchickencare -p --no-create-info --complete-insert --single-transaction --skip-triggers --no-tablespaces --default-character-set=utf8mb4 --ignore-table=chickencare.migrations --ignore-table=chickencare.cache --ignore-table=chickencare.cache_locks --ignore-table=chickencare.sessions --ignore-table=chickencare.jobs --ignore-table=chickencare.job_batches --ignore-table=chickencare.failed_jobs --ignore-table=chickencare.password_reset_tokens --result-file=/tmp/data.sql chickencare
docker cp chickencare-db:/tmp/data.sql data.sql
docker exec chickencare-db rm /tmp/data.sql
```

1. **Replace default passwords in `data.sql` before uploading.** Seeded accounts use `password`, which is visible in this public repo. For each one, swap its hash in the file for a new one:
   ```powershell
   C:\php83\php.exe -r "echo password_hash('NEW-PASSWORD', PASSWORD_BCRYPT, ['cost' => 12]);"
   ```
2. If the first line of the file mentions `sandbox mode`, delete that line.
3. **Databases → the new database → Import dump**: choose the file and **untick "Recreate the database"**. The file holds only data, and recreating would drop the tables.
4. Compare the row counts from `db:show --counts` with the local database, then delete `data.sql`.

### 11. Check

```powershell
curl.exe -I https://SITE/                      # 200
curl.exe -I http://SITE/                       # 301 to https
curl.exe -I https://SITE/login                 # 200
curl.exe -I https://SITE/build/manifest.json   # 200
curl.exe -I https://SITE/sw.js                 # 200, no-cache
curl.exe -I https://SITE/.env                  # 403 or 404, never 200
```

`about` in the Artisan tab should show production, debug off, and config, routes and views cached. Then sign in and open a few pages.

### Later deploys

1. **Git → Pull now → Deploy now**. This also turns maintenance mode on and off and runs Composer.
2. If JS or SCSS changed, repeat step 8 straight away.
3. In the Artisan tab run `migrate --force`, then `optimize`. Do not skip this: a deploy clears the config cache but leaves the old route cache in place.

---

## Troubleshooting

- **`php: command not found` after a deploy** → Plesk's Git deploy actions cannot find PHP on chicken.gost.rs. Leave them off and run the commands in Laravel Toolkit's Artisan tab.
- **500 on any page** → check `storage/logs/laravel.log`
- **"Vite manifest not found"** → rebuild and upload `public/build/`
- **"php version 8.1 does not satisfy"** on composer → Toolkit is using wrong CLI version; select PHP 8.3 in the composer UI
- **"Nothing to migrate"** but app breaks → DB schema may be partial; check tables exist for any DB-backed drivers in `.env`. Note production sessions/cache are on **Redis** (not the `sessions`/`cache` tables); only `QUEUE_CONNECTION=database` still needs the `jobs` table.
- **Random logouts after a deploy** → likely Redis key eviction on a shared instance; set `SESSION_DRIVER=file` and keep Redis for `CACHE_STORE` only (see Redis section).
- **A change "deployed" but isn't live** → commits are probably on a feature branch; Plesk pulls `main`. Merge to `main`. If it's a frontend change, also rebuild and upload `public/build/`.
- **"could not read Username" on Git pull** → repo is private or URL typo; use public HTTPS URL or SSH deploy key
- **Permissions errors writing logs/cache** → `storage/` and `bootstrap/cache/` need 755 or 775, owned by Plesk system user
