# RP Beyond Limits — Updated Fix Guide (2026-09-17 evening)

## What I found by inspecting your live site

I checked your deployed site at `https://palevioletred-hyena-544309.hostingersite.com/` and ran the `/diagnostic.php` page. Here's what's actually happening:

### Diagnostic results from your live site

| Check | Status | Found |
|-------|--------|-------|
| PHP version | ✓ OK | 8.3.33 |
| Extension: pdo, pdo_mysql, mbstring, json, openssl, session, fileinfo | ✓ OK | all loaded |
| **config/config.php exists** | **✗ FAIL** | **NO — only config.example.php present** |
| .htaccess exists | ✓ OK | yes |
| database/schema.sql exists | ✓ OK | yes |
| database/data.sql exists | ✓ OK | yes |

### Root cause of both your reported issues

**You haven't yet created `config/config.php` with real database credentials.** That single missing file is the root cause of both problems:

1. **Discover/Directory shows "Couldn't load resources"** — the PHP API endpoint tries to connect to MySQL, fails because there's no real DB config, and returns an error.
2. **Learn thumbnails don't show** — the API endpoint that lists videos also needs the DB; without it, it returns an error and the page couldn't render thumbnails.

The new code I shipped (which is now live on your site — the API correctly returns `{"error":"db_not_ready",...}`) tells you this. But you still need to complete the setup.

## New in this update — Learn videos now work WITHOUT database setup

I just updated `/api/featured_videos.php` to use **YouTube's free public RSS feed** for the RP Beyond Limits channel (channel ID `UCAL0RSMSmps9eYXTa2CEVtg`, resolved from the `@RPBeyondLimits` handle).

This means:
- The Learn page will now show **real RP Beyond Limits YouTube videos with thumbnails** — even before you set up the database
- No API key required (YouTube's RSS feed is public and free)
- 6 latest videos will appear, with thumbnails, titles, descriptions, publish dates, and an embedded player
- A modal player opens when you click a video (uses youtube-nocookie.com for privacy)
- 30-minute server-side cache so we don't hammer YouTube

Verified working RSS feed returns videos like:
- "The Invisible Challenges of Retinitis Pigmentosa | Living With RP"
- "This RP Therapy Was Just Cleared for Human Trials — And It Doesn't Need to Know Your Gene"
- "A New RP Therapy That Doesn't Care Which Gene You Have"
- "Stem Cell Photoreceptors for RP: First Universal Therapy Enters Trials"
- "Build Your Strategy"
- "RP Treatment Costs Insurance, Affordability & Planning Ahead"

All with real thumbnails at `https://i.ytimg.com/vi/VIDEO_ID/hqdefault.jpg` (verified reachable, returns 200 with JPEG image).

## New in this update — Homepage status banner

The `app.js` now does a pre-flight check on every page load (cached per session). If the database isn't ready, a gold banner appears at the top of every page:

> ⚠️ The directory database is not yet configured. **Run diagnostic →**

This makes it impossible to miss that setup is incomplete.

## Files changed in this update

Upload these files to your existing deployment (overwriting the old ones):

1. **`assets/js/app.js`** — new FeaturedVideos module with RSS fallback + modal player + DB status banner
2. **`sw.js`** — bumped cache version to v3
3. **`admin/api/featured_videos.php`** — RSS fallback logic with cURL + file_get_contents + 30-min file cache
4. **`diagnostic.php`** — added `simplexml`, `xml`, `curl` extension checks

Or just re-deploy the full updated ZIP — it's at `/home/z/my-project/download/rp-beyond-limits.zip`.

## Still TODO: complete the database setup

After deploying this update, the Learn page will work immediately (videos show with thumbnails via RSS fallback).

But the Discover directory, Clinical Trials, Resource details, and CMS login still require the database. To complete setup:

### Step 1: Create the MySQL database in Hostinger
1. Log in to **hPanel**
2. Go to **Databases → MySQL Databases**
3. Click **Create Database**
4. Choose a name (e.g. `rpbeyond`), username, and generate a strong password
5. **Save the credentials somewhere safe** — you'll need them next
6. Assign the user to the database with **All Privileges**

### Step 2: Create `config.php`
1. In **File Manager**, navigate to `public_html/config/`
2. Right-click `config.example.php` → **Duplicate** → rename the copy to `config.php`
3. Open `config.php` for editing
4. Update these four lines with your real values from Step 1:

```php
const DB_HOST = 'localhost';              // keep as localhost
const DB_NAME = 'u123456789_rpbeyond';    // your real DB name from hPanel
const DB_USER = 'u123456789_rpbeyond';    // your real DB username from hPanel
const DB_PASS = 'your_real_strong_password'; // the password you set in Step 1
```

5. Generate a random APP_KEY. In hPanel → **Advanced → Terminal**, run:
   ```
   php -r "echo bin2hex(random_bytes(32));"
   ```
   Copy the 64-character hex output and paste it as the value of `APP_KEY`:

```php
const APP_KEY = 'paste_the_64_char_hex_string_here';
```

6. Save the file

### Step 3: Import the database schema and data
1. In hPanel, go to **Databases → phpMyAdmin**
2. Click your database name in the left sidebar
3. Click the **Import** tab
4. Click **Choose File** and select `database/schema.sql` from your deployment
5. Click **Go** — this creates all 35 tables
6. Repeat for `database/data.sql` — this loads:
   - 762 directory entries
   - 275 clinical trials
   - 927 trial site contacts
   - 250 country coverage records
   - 598 candidate review rows
   - 74 previous research records
   - 45 related trial leads
   - Default CMS owner account
   - Default app settings + feature flags

### Step 4: Verify
1. Visit `https://palevioletred-hyena-544309.hostingersite.com/diagnostic.php` — all checks should be green ✓
2. Visit `https://palevioletred-hyena-544309.hostingersite.com/discover/` — 762 resources should load with country/category dropdowns populated
3. Visit `https://palevioletred-hyena-544309.hostingersite.com/discover/?country=Pakistan` — should filter to Pakistan resources
4. Visit `https://palevioletred-hyena-544309.hostingersite.com/learn/` — should show 6 YouTube thumbnails (this already works after the new update)
5. Visit `https://palevioletred-hyena-544309.hostingersite.com/discover/trials/` — should show 275 trials
6. Visit `https://palevioletred-hyena-544309.hostingersite.com/admin/login.php` — sign in with `owner@rpbeyondlimits.local` / `ChangeMe!2026` and **immediately change the password**

## Quick checklist

- [ ] Re-deploy updated ZIP (or upload the 4 changed files)
- [ ] Verify Learn page shows YouTube thumbnails (works immediately, no DB needed)
- [ ] Create MySQL database in hPanel (Databases → MySQL Databases → Create Database)
- [ ] Copy `config/config.example.php` → `config/config.php`
- [ ] Edit `config.php` with real DB credentials + generated APP_KEY
- [ ] Import `database/schema.sql` via phpMyAdmin
- [ ] Import `database/data.sql` via phpMyAdmin
- [ ] Visit `/diagnostic.php` — all green ✓
- [ ] Visit `/discover/` — 762 resources load
- [ ] Visit `/admin/login.php` — sign in + change password
- [ ] Set up 3 cron jobs (see INSTALL.md)
- [ ] Configure backups (see INSTALL.md)

## What you can do RIGHT NOW without any setup

After deploying this update, these features work immediately:
- ✅ Homepage with hero + stats
- ✅ Learn page with 6 real RP Beyond Limits YouTube videos + thumbnails + embedded player
- ✅ Reading Tools: Magnifier (camera), OCR (Tesseract.js), Read aloud (Web Speech)
- ✅ Organize page (tasks, notes, reminders — localStorage)
- ✅ Settings page (display preferences — localStorage)
- ✅ Today page (shows local tasks/reminders)
- ✅ About / Privacy / Accessibility statement pages
- ✅ PWA installable (mobile + desktop)

These features need the database:
- ⏳ Discover/Directory (762 resources)
- ⏳ Clinical Trials Explorer (275 trials)
- ⏳ Resource detail pages
- ⏳ Trial detail pages
- ⏳ Saved resources sync (account-based)
- ⏳ CMS login + admin dashboard

Once you complete the 4-step database setup above, everything will work.
