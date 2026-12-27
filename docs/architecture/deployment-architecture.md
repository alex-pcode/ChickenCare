# Deployment Architecture

| Environment | Where | Database | Sessions and cache |
|-------------|-----|----------|---------|
| Local | `http://127.0.0.1:8000` | `chickencare-db` Docker container | Files |
| Production | Plesk shared host | Remote | Redis |

There is no CI/CD and no staging. Plesk pulls `main`; `public/build/` is not in git and is uploaded by hand. A change to both PHP and front-end files is live only when both halves are there. The steps, the htmx 4 note and the PWA limits are in `DEPLOY.md`.

## Production Build

```bash
pnpm run build                      # Minified CSS/JS
php artisan optimize                 # Cache config, routes, views
```

---
