# RP Beyond Limits — Installation & Deployment Guide

This guide walks through installing the complete RP Beyond Limits application on a Hostinger Standard shared hosting plan (PHP 8 + MySQL). The application is a **static frontend** + **PHP CMS** + **MySQL database**.

---

## 1. Prerequisites

### On Hostinger
- A **Hostinger shared hosting** plan (Standard or higher) with:
  - PHP 8.1 or later
  - MySQL 5.7+ or MariaDB 10.3+
  - Apache with `mod_rewrite`, `mod_headers`, `mod_deflate`, `mod_expires`
  - SSL certificate (free Let's Encrypt available)
  - Cron Jobs (1 job minimum; up to 3 recommended)
  - File Manager or FTP access
  - phpMyAdmin access

### On your computer
- The full project ZIP (`rp-beyond-limits.zip`)
- A text editor (for one-time config editing)
- An SFTP/FTP client (e.g. FileZilla) — optional, File Manager works too

---

## 2. Deploy the files

### Option A — File Manager (easiest)
1. Log in to **hPanel** → **File Manager**.
2. Navigate to `public_html/` (the web root for your primary domain).
3. Upload `rp-beyond-limits.zip` to `public_html/`.
4. Right-click → **Extract**. The contents of the ZIP should appear inside `public_html/` directly (you should see `index.html`, `admin/`, `discover/`, `assets/`, etc. alongside this README).
5. **Delete the ZIP** after extraction.

### Option B — FTP/SFTP
1. Connect via FTP using your Hostinger credentials.
2. Upload the contents of the unzipped folder to `public_html/`.
3. Preserve folder structure (don't flatten — subdirectories like `admin/`, `discover/`, `assets/` must remain intact).

### After upload, your `public_html/` should look like:
```
public_html/
├── index.html
├── 404.html
├── 500.html
├── .htaccess
├── manifest.json
├── sw.js
├── admin/
├── assets/
├── discover/
├── learn/
├── read/
├── organize/
├── today/
├── settings/
├── about/
├── config/      (BLOCKED from HTTP via .htaccess — contains config.php with DB credentials)
├── database/    (BLOCKED from HTTP via .htaccess — contains schema.sql + data.sql)
├── scripts/     (BLOCKED from HTTP via .htaccess — contains Python ETL)
└── docs/        (BLOCKED from HTTP via .htaccess — internal docs)
```

---

## 3. Create the database

1. In **hPanel**, go to **Databases → MySQL Databases**.
2. Click **Create Database**.
   - Database name: e.g. `u123456789_rpbeyond` (note the full name shown)
   - Username: e.g. `u123456789_rpbeyond`
   - Password: **generate a strong password** and **save it somewhere safe**
3. Assign the user to the database with **All Privileges**.
4. Open **phpMyAdmin** for the new database.
5. Switch to the **Import** tab.
6. Upload `database/schema.sql` first → **Go**. This creates all tables.
7. Upload `database/data.sql` → **Go**. This loads 762 directory entries, 275 clinical trials, 927 trial sites, 250 country coverage records, 203 maps logs, 598 candidate rows, 74 previous research records, 45 trial leads, plus the default CMS owner account and default settings.

---

## 4. Configure the application

1. In File Manager, navigate to `public_html/config/`.
2. Copy `config.example.php` to `config.php`.
3. Edit `config.php` and update these constants:

```php
const DB_HOST = 'localhost';
const DB_NAME = 'u123456789_rpbeyond';  // full DB name from step 3
const DB_USER = 'u123456789_rpbeyond';  // full username from step 3
const DB_PASS = 'YOUR_REAL_STRONG_PASSWORD';

// Generate a random 32-char key:
//   On Hostinger: open Terminal (if available) and run:
//   php -r "echo bin2hex(random_bytes(32));"
// Paste the output below:
const APP_KEY = 'YOUR_RANDOM_32_CHAR_HEX_STRING';

const SITE_URL = 'https://your-domain.com';
```

4. **Save** the file.
5. **Permission check**: ensure `config/config.php` has permissions `640` (readable by web server only). Right-click → **Permissions**.

---

## 5. Change the default CMS owner password

1. Open `https://your-domain.com/admin/login.php` in your browser.
2. Sign in with:
   - Email: `owner@rpbeyondlimits.local`
   - Password: `ChangeMe!2026`
3. You will be prompted to change your password on first use (you can do this from the CMS — Users → Edit your account).
4. **Important**: change the email address too — go to **Users** → click your account → update email → **Save**.

---

## 6. Enable HTTPS

1. In **hPanel → SSL** → install the free Let's Encrypt certificate for your domain.
2. The `.htaccess` file already forces HTTPS for all traffic.
3. After installation, verify by visiting `http://your-domain.com` — you should be redirected to `https://`.

---

## 7. Set up cron jobs

In **hPanel → Cron Jobs**, add these three jobs (replace `u123456` with your actual Hostinger user ID, and adjust the path if your `public_html` is at a different location):

| Schedule | Description | Command |
|----------|-------------|---------|
| `0 2 * * *` (daily at 02:00) | Daily tasks — analytics compaction, stale record flagging | `/usr/bin/php -f /home/u123456/public_html/admin/cron/daily_tasks.php` |
| `0 */6 * * *` (every 6 hours) | YouTube sync (no-op if API key not configured) | `/usr/bin/php -f /home/u123456/public_html/admin/cron/sync_youtube.php` |
| `0 3 * * 1` (Monday 03:00) | Source link checker | `/usr/bin/php -f /home/u123456/public_html/admin/cron/check_sources.php` |

**Note**: cron jobs run silently — you won't see output. To test, run them manually from the **Run** button in hPanel.

---

## 8. Test the installation

Visit these URLs in your browser and confirm:

| URL | Expected |
|-----|----------|
| `https://your-domain.com/` | Homepage with hero, category browse, stats |
| `https://your-domain.com/discover/` | Directory search loads, results appear after JS runs |
| `https://your-domain.com/discover/?q=hospital` | Search returns matching resources |
| `https://your-domain.com/discover/?country=Pakistan` | Filter by country works |
| `https://your-domain.com/discover/trials/` | Clinical trials list loads |
| `https://your-domain.com/admin/` | Redirects to login page |
| `https://your-domain.com/admin/login.php` | Login form appears |

If any of these fail, check the troubleshooting section below.

---

## 9. Set up backups

### File backup
In **hPanel → Files → Backups** (Hostinger offers weekly automatic backups on Standard plan). For manual backups, use **Files → Backup → Generate**.

### Database backup
1. In phpMyAdmin → select your database → **Export** → **Quick** → **Go**.
2. Save the `.sql` file to your computer.

### Automated daily DB backup (optional, via cron)
Add a cron job:
```
0 1 * * * mysqldump -u USERNAME -pPASSWORD DATABASE_NAME | gzip > /home/u123456/backups/rpbeyond_$(date +\%Y\%m\%d).sql.gz
```
(replace `USERNAME`, `PASSWORD`, `DATABASE_NAME` with real values)

Old backups accumulate; manually prune or add `&& find /home/u123456/backups/ -mtime +30 -delete` to remove backups older than 30 days.

---

## 10. Troubleshooting

### "Database connection failed" alert on CMS dashboard
- Verify `config/config.php` has correct DB credentials.
- Verify the database user has **All Privileges** on the database.
- Check that the `app_settings` table exists (run `database/schema.sql` if not).
- Verify `localhost` is the correct host (it is on Hostinger).

### Pages return 404
- Ensure `.htaccess` is uploaded (it's a hidden file — enable **Show hidden files** in File Manager).
- Confirm `mod_rewrite` is enabled (it is by default on Hostinger).
- If using a subdomain or subfolder, adjust RewriteBase in `.htaccess`.

### CSS missing or styling broken
- Clear browser cache.
- Check that `assets/css/styles.css` is uploaded and accessible at `/assets/css/styles.css`.
- Verify file permissions: `644` for files, `755` for directories.

### CMS login fails
- Verify the `data.sql` was imported (creates the default owner account).
- Default email: `owner@rpbeyondlimits.local`, default password: `ChangeMe!2026`.
- If password doesn't work, regenerate the hash:
  ```php
  // Run via SSH/Terminal:
  php -r "echo password_hash('NewPassword2026', PASSWORD_BCRYPT);"
  ```
  Then run in phpMyAdmin:
  ```sql
  UPDATE cms_users SET password_hash='$2y$10$...' WHERE email='owner@rpbeyondlimits.local';
  ```

### Cron job not running
- Verify the PHP path (`which php` is usually `/usr/bin/php` on Hostinger).
- Check the cron log in hPanel → Cron Jobs → **Logs**.
- Try running the script manually first to see the error.

### Search returns no results
- Check the database loaded: `SELECT COUNT(*) FROM directory_entries;` should return `762`.
- Verify FULLTEXT index exists: `SHOW INDEX FROM directory_entries;` should show `ft_dir_search`.
- For small result sets (< 3 rows), MySQL FULLTEXT may return 0 — this is normal MySQL behavior, the SQL falls back to LIKE matching.

### Analytics beacon 500 error
- Check `analytics_events` table exists.
- Verify `meta` column is `JSON` type (not `TEXT`).

---

## 11. What's installed

After successful deployment, your site includes:

**Public (static) pages**
- Home page (hero + category browse + stats + features)
- Today, Learn, Read, Discover, Organize, Settings sections
- About / Accessibility statement / Privacy notice / Contact
- Reading tools: Magnifier (camera), OCR (Tesseract.js), Read aloud (Web Speech)
- Personal organization: Tasks, Notes, Reminders, Saved resources (localStorage)
- Custom 404 and 500 error pages
- PWA manifest + service worker for installability and offline shell
- Full accessibility: dark mode, high contrast, large-text, reduced motion, keyboard nav, screen-reader markup

**Public PHP JSON API** (called by the static frontend)
- `GET /api/directory?q=&country=&category=&page=`
- `GET /api/resource/SLUG`
- `GET /api/trials?q=&status=&page=`
- `GET /api/trials/NCT...`
- `GET /api/filters` (countries, categories, etc.)
- `GET /api/saved` (saved resources for current session)
- `GET /api/featured_videos`
- `POST /api/analytics` (privacy-conscious event beacon)
- `POST /api/support` (contact form)

**Admin CMS** (`/admin/`)
- Login (bcrypt + sessions + CSRF + throttling)
- Dashboard (12 KPIs + quick actions + jobs requiring attention)
- Directory (list + edit + bulk publish/archive/feature)
- Data Imports (batches + upload + errors + reconciliation)
- Clinical Trials (list + edit + leads review)
- Research (coverage + maps log + candidates + previous)
- Content (articles, videos, FAQs, pages, announcements)
- Users (CMS accounts — owner-only mutations)
- Analytics (7-day/30-day/90-day charts + zero-result report)
- Support (request inbox + status workflow)
- Settings (site + feature flags + announcements)
- Audit Log (paginated history)
- System Status (DB health, counts, cron config, backup help)

**Database** (MySQL, all 8 worksheets from the source workbook preserved):
- 762 directory entries
- 275 clinical trials
- 927 trial site contacts
- 250 country coverage records
- 203 maps search log rows
- 598 candidate review rows
- 74 previous research records
- 45 related trial leads
- Full import lineage (import_batches + import_rows for every source row)
- All taxonomies (countries, regions, categories, provider types, provider groups)
- Default CMS owner account (password: `ChangeMe!2026` — **must change on first login**)

---

## 12. Update workflow (for future Excel imports)

When you receive an updated `Global RP Directory.xlsx` workbook:

1. Sign in to the CMS as `owner`.
2. Go to **Data Imports → Upload**.
3. Upload the new `.xlsx`.
4. The system will inspect and stage the rows in `import_rows` (preserving all raw values).
5. Review the reconciliation report (per-worksheet accounted vs unaccounted — should always be **0 unaccounted**).
6. Approve and commit the batch.
7. Records remain in draft state until you publish them.
8. Existing record IDs are preserved; updates apply on top.

If your PHP environment does not have PhpSpreadsheet installed (typical on shared hosting), the upload form will fall back to **manual mode**: it tells you to upload the file via File Manager to `admin/uploads/` and run the bundled Python script:

```bash
python3 /home/u123456/public_html/scripts/build_data.py /home/u123456/public_html/admin/uploads/Global-RP-Directory.xlsx
```

This regenerates `database/schema.sql` and `database/data.sql`, which you then re-import via phpMyAdmin (overwriting the previous load).

---

## 13. Rollback

If a deployment goes wrong:

1. **File rollback**: restore from Hostinger's weekly backup (Files → Backups → Restore).
2. **Database rollback**: import the previous `.sql` dump via phpMyAdmin → Import.
3. **Config rollback**: keep `config.php` from the previous working version.

---

## 14. Support

For CMS help, see `/docs/OWNER-MANUAL.md` inside the deployed `docs/` folder.
For technical issues, check `/docs/DEPLOYMENT-HOSTINGER.md` and the in-CMS **System Status** page.
