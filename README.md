# RP Beyond Limits

> Global RP resource directory + accessibility hub + Admin CMS — for people with Retinitis Pigmentosa and low vision.

## What's in this package

This is the complete, deployable RP Beyond Limits application — a **static website** (HTML5/CSS3/vanilla JS) with a separately-secured **PHP CMS** and a **MySQL database**, designed for **Hostinger Standard shared hosting**.

### Brand
- Navy blue (#1a237e) + Gold (#c9a227) + White
- Logo: stylized eye with gold swooshes and star

### Public site (static)
- Home page with hero search + category browse + stats
- Discover / Global RP Directory (search, filter, paginate, detail pages)
- Clinical Trials Explorer (with safety disclaimer)
- Learning Centre (articles + featured videos)
- Reading Tools (camera magnifier, OCR, text-to-speech, contrast tools)
- Organize (tasks, notes, reminders, saved resources — localStorage)
- Today (day-at-a-glance)
- Settings (display preferences, notifications, privacy)
- About / Accessibility statement / Privacy notice / Contact
- 404 / 500 error pages
- PWA manifest + service worker (installable, offline shell)
- Full accessibility: WCAG 2.2 AA target — dark mode, high contrast, large text, reduced motion, keyboard nav, screen-reader markup

### Admin CMS (PHP)
- Login (bcrypt + sessions + CSRF + throttling)
- Dashboard (12 KPIs + quick actions + jobs requiring attention)
- Directory management (CRUD + bulk publish/archive/feature + revisions)
- Data Imports (Excel upload + staging + reconciliation + rollback)
- Clinical Trials + Related Leads review
- Research dashboard (coverage, maps log, candidates, previous research)
- Content management (articles, videos, FAQs, pages, announcements)
- User management (5 roles: owner/editor/reviewer/support/tech)
- Analytics (date-range charts + zero-result report + popular resources)
- Support request inbox + workflow
- Site settings + feature flags
- Audit log (paginated history)
- System status (DB health, counts, cron config, backup help)

### Database (MySQL)
- 35 tables, FULLTEXT indexes for search
- All 8 worksheets from the source workbook preserved:
  - Directory: 762 entries (37 columns each)
  - Clinical Trials: 275 trials
  - Trial Site Contacts: 927 sites
  - Country Coverage: 250 countries
  - Maps Search Log: 203 entries
  - Candidate Review: 598 candidates
  - Previous Research: 74 records
  - Related Trial Leads: 45 leads
- **3,134 total meaningful source rows — all accounted for, zero silent data loss**

## Quick start

1. **Read** `docs/INSTALL.md` — full deployment walkthrough.
2. **For non-technical owners**: `docs/OWNER-MANUAL.md` explains the CMS in plain language.
3. **For developers**: `docs/DEPLOYMENT-HOSTINGER.md` covers architecture, security, performance.
4. **Data reference**: `docs/DATA-DICTIONARY.md` documents every table and column.

## Default CMS login

- URL: `/admin/login.php`
- Email: `owner@rpbeyondlimits.local`
- Password: `ChangeMe!2026`

**Change the password and email immediately on first login.**

## Stack

| Layer | Tech |
|-------|------|
| Public frontend | Pure HTML5 / CSS3 / vanilla JavaScript (no build step) |
| CMS + API | PHP 8.1+ with PDO (no Composer dependencies) |
| Database | MySQL 5.7+ / MariaDB 10.3+ |
| Search | MySQL FULLTEXT + indexed columns |
| PWA | Web App Manifest + Service Worker |
| Reading tools | WebRTC camera, Tesseract.js (CDN), Web Speech API |
| Auth | PHP sessions, bcrypt, CSRF tokens, role-based access |
| Scheduled tasks | Hostinger cron (3 jobs: daily tasks, YouTube sync, source link checker) |

## Compatibility

Designed for **Hostinger Standard shared hosting** (PHP 8 + MySQL). Does NOT require:
- Node.js runtime
- Composer
- Redis
- Elasticsearch
- Docker / Kubernetes
- VPS root access
- Persistent worker processes

## File structure

The deployable application is at the root of the ZIP. Extract the contents directly into `public_html/` on Hostinger.

```
rp-beyond-limits/                ← extract to public_html/
├── index.html, 404.html, 500.html  ← static public site
├── .htaccess                      ← routing + security + caching
├── manifest.json, sw.js           ← PWA
├── assets/css/, assets/js/, assets/img/
├── discover/, learn/, read/, organize/, today/, settings/, about/
├── admin/                         ← PHP CMS (auth-gated)
│   ├── login.php, logout.php, index.php (dashboard)
│   ├── directory.php, directory_edit.php
│   ├── imports.php, import_run.php
│   ├── trials.php, trial_edit.php
│   ├── content.php, content_edit.php
│   ├── taxonomy.php, sources.php, duplicates.php
│   ├── research.php
│   ├── users.php, analytics.php, support.php
│   ├── settings.php, audit.php, system.php
│   ├── includes/                  ← bootstrap, DB, Auth, CMSLayout (.htaccess-denied)
│   ├── api/                       ← public JSON endpoints + admin AJAX endpoints
│   ├── cron/                      ← daily_tasks.php, sync_youtube.php, check_sources.php
│   ├── views/                     ← login, 403, login_register (.htaccess-denied)
│   └── .htaccess                  ← protects sensitive paths
├── config/                        ← BLOCKED from HTTP via .htaccess
│   └── config.example.php         ← copy to config.php on production
├── database/                      ← BLOCKED from HTTP via .htaccess
│   ├── schema.sql                 ← all 35 tables (DDL)
│   ├── data.sql                   ← seed data (7.1MB) — 3,134 source rows
│   ├── reconciliation_report.txt  ← per-sheet accounting
│   ├── migrations/                ← (for future schema changes)
│   └── backups/                   ← store manual SQL dumps here
├── scripts/                       ← BLOCKED from HTTP via .htaccess
│   └── build_data.py              ← Python ETL: Excel → schema.sql + data.sql
├── docs/                          ← BLOCKED from HTTP via .htaccess
│   ├── INSTALL.md
│   ├── OWNER-MANUAL.md
│   ├── DEPLOYMENT-HOSTINGER.md
│   └── DATA-DICTIONARY.md
├── .gitignore
└── README.md (this file)
```

## License & disclaimer

RP Beyond Limits — global RP resource directory and accessibility hub.
Listing in the directory does not imply endorsement, treatment recommendation, or suitability.
Always verify with the provider and consult qualified medical professionals for clinical decisions.
