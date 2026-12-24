# RP Beyond Limits — Hostinger Standard Deployment Guide

This guide explains the technical deployment process for the RP Beyond Limits static frontend + PHP CMS + MySQL database on Hostinger Standard shared hosting.

For non-technical setup instructions, see **INSTALL.md**.

---

## Architecture summary

```
┌─────────────────────────────────────────────────────────────────┐
│                    Hostinger Standard shared hosting           │
│                   (Apache + PHP 8 + MySQL 5.7+)                │
│                                                                 │
│   public_html/                                                  │
│   ├── index.html, *.html  ← static public site (PWA-ready)     │
│   ├── .htaccess           ← routing + caching + security        │
│   ├── manifest.json, sw.js ← PWA                                │
│   ├── assets/             ← CSS, JS, images (cacheable)         │
│   ├── discover/, learn/, ...  ← section pages                   │
│   ├── admin/              ← PHP CMS (separate, auth-gated)     │
│   │   ├── login.php, dashboard.php, directory.php, ...          │
│   │   ├── api/            ← public JSON endpoints (no auth)     │
│   │   ├── cron/           ← scheduled task scripts              │
│   │   ├── includes/       ← bootstrap + classes (denied access) │
│   │   └── views/          ← PHP view partials (denied access)   │
│   ├── config/             ← config.php (NEVER commit)          │
│   └── database/           ← schema.sql + data.sql + backups    │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

## Compatibility

This architecture was chosen because:
- Hostinger Standard shared hosting supports PHP 8.x and MySQL — **not** Node.js runtimes, persistent workers, Docker, Redis, or Elasticsearch.
- The user spec explicitly says: *"adapt the application rather than forcing a hosting upgrade"*.
- Pure static frontend (no PHP for public pages) gives the fastest page load and best caching.
- PHP CMS is a small, focused admin area that lives under `/admin/` with strict access controls.

**Stack used**:
- Static HTML5/CSS3/vanilla JS for public pages (no build step, no framework, cacheable).
- Pure PHP 8 with PDO for CMS + API (no Composer dependencies).
- MySQL with FULLTEXT search for directory + trials.
- Browser APIs (WebRTC camera, Tesseract.js CDN, Web Speech API) for reading tools.
- No Redis, no queue, no VPS — fully Hostinger Standard compatible.

## Performance

- **Static pages** are cached by the browser (via `.htaccess` Expires headers) and by the service worker (PWA installable).
- **API calls** use MySQL FULLTEXT + indexed columns — typical response < 100ms for 762 records.
- **Pagination** is server-side — never downloads all records to the browser.
- **CSS/JS** are minified-deferred-loaded and cached for 7 days.
- **Images** are SVG (logo) and small PNGs (icons) — total weight < 30KB.

## Security

- **HTTPS enforced** via `.htaccess` (free Let's Encrypt on Hostinger).
- **Security headers**: CSP, X-Content-Type-Options, X-Frame-Options, Referrer-Policy, HSTS.
- **Admin authentication**:
  - PHP native sessions with `HttpOnly`, `Secure`, `SameSite=Lax` cookies.
  - bcrypt password hashing (PHP `password_hash`).
  - Login throttling (5 attempts → 15-minute lock).
  - Session ID regeneration on successful login (prevent fixation).
- **CSRF**: every POST form includes a CSRF token; every POST handler verifies it.
- **SQL injection**: PDO prepared statements throughout; no string interpolation of user input.
- **XSS**: all dynamic output escaped with `htmlspecialchars(... ENT_QUOTES, 'UTF-8')`.
- **Authorization**: every CMS page calls `Auth::requirePermission(...)` or `Auth::requireRole(...)` server-side.
- **File access**: `includes/`, `views/`, `uploads/` directories are denied direct HTTP access via `.htaccess`.
- **Audit log**: every material change is recorded with before/after values.
- **Sensitive files**: `config.php` should be permission `640`; `.env`, `composer.json`, `.sql` files are blocked at the web server level.

## Database schema

Defined in `database/schema.sql`. 35 tables covering:

- **Authentication & users**: cms_users, public_users, audit_log
- **Taxonomies**: countries, regions, categories, provider_types, provider_groups, sources
- **Import pipeline**: import_batches, import_rows (full lineage)
- **Directory**: directory_entries (with FULLTEXT `ft_dir_search`), directory_entry_sources, directory_revisions, verification_events
- **Clinical trials**: clinical_trials (FULLTEXT `ft_ct_search`), clinical_trial_sites, related_trial_leads
- **Research**: country_coverage, maps_search_log, candidate_review, previous_research
- **Content**: articles, learning_categories, videos, faqs, pages, announcements, affiliate_products
- **Personal organisation**: user_tasks, user_lists, user_list_items, user_events, user_notes, user_reminders, saved_resources
- **Analytics**: analytics_events, search_analytics
- **Support**: support_requests, incorrect_information_reports
- **Settings**: app_settings, feature_flags

Seed data in `database/data.sql`:
- 762 directory entries
- 275 clinical trials
- 927 trial site contacts
- 250 country coverage records
- 203 maps search log rows
- 598 candidate review rows
- 74 previous research records
- 45 related trial leads
- 3,134 total meaningful source rows staged in `import_rows` (zero unaccounted)
- Default CMS owner account
- Default app settings
- Default feature flags (all off — enable via CMS)

## Cron jobs

Three scheduled tasks (configured via hPanel → Cron Jobs):

| Schedule | Script | Purpose |
|----------|--------|---------|
| `0 2 * * *` | `admin/cron/daily_tasks.php` | Compact old analytics, flag stale records for re-review, prune audit log, prune search analytics, deactivate dormant public users (privacy) |
| `0 */6 * * *` | `admin/cron/sync_youtube.php` | Pull latest videos from YouTube API (no-op if API key not configured) |
| `0 3 * * 1` | `admin/cron/check_sources.php` | Rate-limited HEAD request against directory URLs to detect broken links |

All scripts use `flock()` to prevent concurrent execution.

## Backup strategy

1. **Hostinger weekly automatic backups** — enabled by default on Standard plan. Restore via hPanel → Files → Backups.
2. **Database dumps** — via phpMyAdmin Export OR cron mysqldump (see INSTALL.md).
3. **File backups** — via File Manager → Download, or Hostinger's backup tool.
4. **Recovery**: see Rollback section in INSTALL.md.

## Updating

### Update the workbook data
1. CMS → Data Imports → Upload → choose new `.xlsx` → Upload.
2. Reconciliation report shows what was added/updated.
3. New records stay in draft; review and publish as needed.

If PHP cannot read xlsx (no PhpSpreadsheet), the system falls back to manual mode:
1. Upload workbook to `admin/uploads/` via File Manager.
2. SSH or Terminal: `python3 scripts/build_data.py /path/to/workbook.xlsx`.
3. Re-import the regenerated `database/data.sql` via phpMyAdmin.

### Update application code
1. Backup current `public_html/` (Files → Backups → Generate).
2. Backup database (phpMyAdmin → Export).
3. Upload new code via File Manager or FTP — overwrite existing files.
4. If schema changed, run any new `database/migrations/*.sql` files in order via phpMyAdmin.
5. Test the site.

## Rollback

1. **Files**: hPanel → Files → Backups → Restore to a previous date.
2. **Database**: phpMyAdmin → Import → select the previous `.sql` dump.
3. **Config**: keep `config/config.php` from before — it has your DB credentials.

## Known limitations

- **No YouTube Data API by default** — `youtube_api_key` is empty in `config.example.php`. The CMS will work without it (videos can be added manually via Content → Videos). To enable automatic sync, get an API key from Google Cloud Console and add it to `config.php`.
- **No OCR on the server** — OCR runs entirely in the browser via Tesseract.js (CDN-loaded). No OCR text is transmitted to the server.
- **No video transcoding** — YouTube embeds are used as-is.
- **No email sending** — Hostinger supports PHP `mail()` if you want to add email notifications for new support requests. Currently the CMS displays them in the Support inbox; you can extend this by adding `mail()` calls in `admin/api/support.php` after the DB insert.
- **No MFA** — single-factor (password) authentication. Adding TOTP/MFA is a future enhancement; the `cms_users` schema can be extended with a `totp_secret` column.
- **No live chat / WebSocket** — the application is request/response. Real-time features would require a separate Node.js process which Hostinger Standard does not support.

## Production readiness checklist

- [ ] `config/config.php` created from `config.example.php` with real DB credentials.
- [ ] Database created in hPanel.
- [ ] `database/schema.sql` imported via phpMyAdmin.
- [ ] `database/data.sql` imported via phpMyAdmin.
- [ ] Default CMS owner password changed.
- [ ] Default CMS owner email changed to a real address.
- [ ] HTTPS enabled (Let's Encrypt).
- [ ] `APP_KEY` set to a random 32-char hex string.
- [ ] Three cron jobs configured in hPanel.
- [ ] Backup strategy configured (Hostinger automatic + manual DB export).
- [ ] Site loads at `https://your-domain.com/` (homepage).
- [ ] Directory search returns results.
- [ ] CMS login works at `/admin/login.php`.
- [ ] CMS Dashboard shows KPIs (not zeros).
- [ ] 404 page works (visit a non-existent URL).
- [ ] Service worker registers (Chrome DevTools → Application → Service Workers).

## Support

For in-app help, see the System Status page (`/admin/system.php`) and the Owner Manual (`/docs/OWNER-MANUAL.md`).
