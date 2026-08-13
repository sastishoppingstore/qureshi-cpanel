# Qureshi Job Hunter — cPanel Deployment

Standalone PHP + React (SPA) build. No Node.js needed on the server.

## What's inside

- `index.html` + `assets/` — built React SPA
- `images/` — static images
- `api/` — PHP backend (jobs, companies, articles, auth, uploads, jooble sync)
- `sitemap.php` — generates `sitemap.xml`
- `uploads/` — admin uploads (writable)
- `.env` — database + API keys configuration

## Deploy to cPanel

1. Download this repo (Code → Download ZIP) or clone it.
2. In cPanel → File Manager → open `public_html`.
3. Upload the ZIP and **Extract** it inside `public_html` (or upload the extracted contents so that `index.html`, `api/`, `images/` etc. are directly inside `public_html`).
4. In cPanel → MySQL → create database + user, and update `.env` if credentials differ:
   - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`
5. Go to `https://yourdomain.com/api/setup` in the browser once. It creates all tables and seed data (idempotent — safe to run multiple times).
6. Make `uploads/` writable (permissions 755 / 775).
7. Make sure Apache `mod_rewrite` is enabled (default on cPanel). Rewrites are handled by `.htaccess` at the root — no config changes needed.

## Admin panel

- URL: `https://yourdomain.com/admin`
- Login: `wafaweb` / `Wafa@1122` (change after first login)

## Cron (Jooble sync)

Optional. Add a cron job in cPanel:

```
curl -s "https://yourdomain.com/api/jooble-sync?cron=jooble_cron_secret_2026_qjh" >/dev/null 2>&1
```

Run it once per day (or every few hours). `CRON_SECRET_KEY` and `JOOBLE_API_KEY` live in `.env`.

## Notes

- SPA fallback: all non-file routes serve `index.html` via `.htaccess`.
- Uploaded files are stored in `uploads/` with unique names; PHP execution inside `uploads/` is blocked.
- To change site name/logo/hero: login to `/admin` → Settings.
