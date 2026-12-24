# RP Beyond Limits — Data Dictionary

This document describes every table and column in the MySQL database, for technical reference.

> This is the authoritative reference. Generated alongside `database/schema.sql`.

## Authentication & users

### `cms_users`
CMS administrator accounts.

| Column | Type | Notes |
|--------|------|-------|
| id | INT UNSIGNED AUTO_INCREMENT PK | |
| email | VARCHAR(190) UNIQUE | Sign-in email |
| name | VARCHAR(190) | Display name |
| password_hash | VARCHAR(255) | bcrypt hash |
| role | ENUM('owner','editor','reviewer','support','tech') | Permission level |
| is_active | TINYINT(1) | 1=can sign in, 0=suspended |
| last_login_at | DATETIME | |
| failed_attempts | INT UNSIGNED | Resets to 0 on success |
| locked_until | DATETIME | NULL when not locked |
| created_at, updated_at | TIMESTAMP | |

### `public_users`
Registered public site users (optional — site works without an account).

| Column | Type | Notes |
|--------|------|-------|
| id, email, password_hash, display_name | | Standard |
| country | VARCHAR(190) | Optional location |
| preferences | JSON | Theme, text size, contrast preferences |
| is_active | TINYINT(1) | |
| created_at, updated_at | TIMESTAMP | |

### `audit_log`
Append-only log of material CMS actions.

| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED PK | |
| user_id | INT UNSIGNED | Nullable — system actions |
| user_email | VARCHAR(190) | Snapshot of email at action time |
| action | VARCHAR(100) | e.g. `directory_publish`, `import_commit` |
| record_type | VARCHAR(60) | e.g. `directory_entries` |
| record_id | VARCHAR(80) | |
| before_value, after_value | LONGTEXT | JSON snapshot |
| ip | VARCHAR(45) | IPv4 or IPv6 |
| created_at | TIMESTAMP | |

## Taxonomies

### `countries`, `regions`, `categories`, `provider_types`, `provider_groups`, `sources`
Each has `id`, `name` (UNIQUE), `slug` (where applicable), and timestamps. `sources` additionally has `url`, `type`, `verification_source`, `evidence_status`, `checked_date`, `link_status` (ok/broken/unknown), `is_active`, `notes`.

## Import pipeline

### `import_batches`
One row per upload event.

| Column | Type | Notes |
|--------|------|-------|
| id | INT UNSIGNED PK | |
| filename | VARCHAR(255) | Original xlsx filename |
| worksheet | VARCHAR(120) | 'ALL' for multi-sheet import |
| snapshot_date | VARCHAR(40) | From Overview sheet |
| row_count | INT UNSIGNED | Total meaningful rows |
| accounted_count | INT UNSIGNED | Total accounted (should equal row_count) |
| status | ENUM('pending','validated','committed','rolled_back') | |
| imported_by | INT UNSIGNED | cms_users.id |
| created_at | TIMESTAMP | |

### `import_rows`
Staged rows preserving the original raw values.

| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT UNSIGNED PK | |
| batch_id | INT UNSIGNED | FK → import_batches.id (CASCADE) |
| worksheet | VARCHAR(120) | |
| excel_row | INT UNSIGNED | Original Excel row number (1-indexed, headers row 1) |
| record_id | VARCHAR(80) | Source Record ID or NCT ID |
| raw_json | LONGTEXT | Full original row as JSON (never modified) |
| fingerprint | VARCHAR(40) | SHA1 of normalized key fields for duplicate detection |
| normalization_status | ENUM('pending','normalized','rejected') | |
| processing_status | ENUM('pending','imported','linked','merged','duplicate','candidate','rejected','archived','internal_only') | |
| linked_entry_id | INT UNSIGNED | FK → directory_entries.id (where applicable) |
| duplicate_of | INT UNSIGNED | Self-reference for known duplicates |
| warning | TEXT | Non-fatal issue description |
| rejection_reason | TEXT | Why this row was rejected (if any) |
| created_at | TIMESTAMP | |

## Directory

### `directory_entries`
Canonical published resources. 762 source rows, with FULLTEXT index `ft_dir_search` covering `organization_name, services, rp_relevance, accessibility, service_area, city, country, public_address`.

37 columns mirroring the source workbook, plus:
- `slug` — URL-safe slug for SEO-friendly URLs
- `organization_name_normalized` — lowercased punctuation-stripped (for duplicate detection + ranking)
- `country_normalized` — alias-normalized (e.g. "USA" → "United States")
- `public_email_normalized` — trimmed + lowercased
- `public_phone_normalized` — digits only
- `publication_status` — ENUM('draft','review','published','archived')
- `is_featured` — TINYINT(1), shown on homepage
- `view_count` — INT UNSIGNED, incremented on detail page view

Indexes: `country`, `region`, `city`, `publication_status`, `provider_group`, `provider_type`, `source_category`, `organization_name_normalized`, `FULLTEXT ft_dir_search`.

### `directory_entry_sources`
Many-to-many linking entries to sources. `entry_id`, `source_id`, `source_url`, `source_type`, `is_primary`.

### `directory_revisions`
Snapshots of entries before each edit. `entry_id`, `user_id`, `snapshot` (LONGTEXT JSON), `created_at`.

### `verification_events`
Independent verification records. `entry_id`, `verified_by`, `verification_source`, `evidence_status`, `notes`, `checked_date`.

## Clinical trials

### `clinical_trials`
275 records. FULLTEXT index `ft_ct_search` covering `study_title, conditions, interventions, lead_sponsor`.

Columns: nct_id (UNIQUE), overall_status, study_title, study_type, phase, lead_sponsor, conditions, interventions, central_contact, public_email, public_phone, minimum_age, maximum_age, sex, registry_update (DATE), registry_url, checked_date, eligibility_text, publication_status, view_count.

### `clinical_trial_sites`
927 records linked to trials by NCT ID. `nct_id` (FK CASCADE), region, country, country_normalized, facility, city, state_province, postcode, site_status, contact_name, contact_email, contact_phone, contact_raw, registry_data.

### `related_trial_leads`
45 records. Review queue: `nct_id`, `study_title`, `conditions`, `review_reason`, `review_status` (ENUM 'unreviewed','relevant','not_relevant','archived'), `notes`.

## Research

### `country_coverage`
250 records. Internal/research dataset, not public. 28 columns mirroring source workbook.

### `maps_search_log`
203 records. Internal research provenance. 15 columns.

### `candidate_review`
598 records. Review queue. Workflow: Unresolved → Investigating → Approved → Added → Rejected → Archived.

### `previous_research`
74 archived records. Optionally linked to a current `directory_entries.id` via `linked_entry_id`.

## Content

### `articles`
Educational articles. `title`, `slug` (UNIQUE), `summary`, `body` (LONGTEXT), `category_id`, `learning_category_id`, `status`, `author_id`, `published_at`, `view_count`.

### `learning_categories`
Categories for articles. `name`, `slug`, `description`, `sort_order`.

### `videos`
YouTube videos. `youtube_id` (UNIQUE), `title`, `description`, `playlist`, `topic_category`, `published_at`, `is_featured`, `transcript` (LONGTEXT), `status` (ENUM 'active','removed','private','embed_disabled','sync_failed').

### `faqs`, `pages`, `announcements`, `affiliate_products`
See schema.sql for full column lists.

## Personal organisation

`user_tasks`, `user_lists`, `user_list_items`, `user_events`, `user_notes`, `user_reminders`, `saved_resources`.

`saved_resources` supports anonymous (session_key) and signed-in (user_id) saving.

## Analytics

### `analytics_events`
First-party privacy-conscious analytics. `event_type` (whitelist: page_view, directory_search, trial_search, resource_view, trial_view, website_click, phone_click, email_click, whatsapp_click, maps_click, appointment_click, save_click, outbound_click, video_view, article_view), `event_value`, `session_key`, `country_filter`, `category_filter`, `meta` (JSON), `ip`, `created_at`.

**Never stores**: OCR text, camera content, personal notes, diagnosis, genetic information, medication history.

### `search_analytics`
Search-specific events. `query`, `result_count` (0 = zero-result), `country_filter`, `category_filter`, `session_key`, `created_at`. Used for the "Zero results" CMS report.

## Support

### `support_requests`
Public contact form submissions. `name`, `email`, `subject`, `message`, `status` (new/in_progress/resolved/closed), `created_at`.

### `incorrect_information_reports`
Public "Report incorrect information" on directory entries. `entry_id`, `reporter_email`, `reporter_name`, `field_reported`, `reported_value`, `correct_value`, `notes`, `status` (new/verified/resolved/rejected).

## Settings

### `app_settings`
Key-value site configuration. Visible/editable in CMS → Settings → Site. Includes: site_name, site_tagline, contact_email, youtube_channel_id, maintenance_message, homepage_hero_title, homepage_hero_subtitle, default_country, review_interval_days.

### `feature_flags`
Boolean feature toggles. CMS → Settings → Features. Keys: affiliate_catalogue, ai_assistant, trial_explorer, announcements, video_notifications, promotional_areas, subscriptions.

---

This data dictionary is regenerated when the schema is updated. Last updated: see `schema.sql` header timestamp.
