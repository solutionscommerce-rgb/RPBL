# RP Beyond Limits — Owner Manual (for non-technical users)

This manual explains how to manage the RP Beyond Limits website through the Admin CMS. You do not need to know coding, SQL, terminal commands or spreadsheet manipulation to operate the system day-to-day.

---

## 1. Signing in

1. Open your web browser and go to:
   `https://your-domain.com/admin/login.php`
2. Enter your email and password.
3. Click **Sign in**.

You will land on the **Dashboard** — a summary of what's happening on the site.

> **First time?** The default account is `owner@rpbeyondlimits.local` with password `ChangeMe!2026`. **Change this immediately** — see section 10 below.

---

## 2. Dashboard overview

The Dashboard shows:

- **KPI cards** — counts of published resources, awaiting-review, countries covered, clinical trials, searches (last 7 days), zero-result searches, resource views, outbound clicks, pending candidates, unreviewed trial leads, new support requests.
- **Quick actions** — shortcuts to common tasks (add resource, import workbook, write article, review zero-result searches, respond to support, settings).
- **Jobs requiring attention** — a list of things that need your eye (drafts, candidates, errors, support requests).

Visit the dashboard at the start of every work session.

---

## 3. Managing the directory

### 3.1 Browse all resources
Click **Directory** in the sidebar. You will see a searchable, paginated list of all 762 directory entries.

**Filters** (top of the page):
- **Search**: type a name, Record ID, city or country.
- **Status**: Draft / Review / Published / Archived.
- **Country**: filter to one country.
- **Category**: filter to one source category.

### 3.2 Edit a resource
1. Find the resource in the list.
2. Click **Edit**.
3. Update the fields you want to change.
4. Click **Save** (keeps current status) or **Save & Publish** (immediately publishes).

### 3.3 Add a new resource
1. Click **+ Add resource** (top right of the Directory page).
2. Fill in at minimum:
   - Organization name
   - Country
   - Source category
3. Add as much other detail as you have (services, contact details, website, etc.).
4. Set **Publication status** to **Published** if you want it visible immediately, or **Draft** to save it for review.
5. Click **Save**.

### 3.4 Bulk actions
1. Tick the checkboxes next to multiple resources.
2. At the bottom of the table, choose an action:
   - **Publish** — make visible on the public site.
   - **Move to draft** — hide temporarily (keeps the record).
   - **Archive** — keep the record but hide it from public search.
   - **Mark as featured** — show on homepage.
   - **Remove featured** — remove from homepage.
3. Click **Apply**.

### 3.5 Categories, provider types, provider groups, countries
Click **Directory → Categories** (or Provider groups / Provider types / Countries) to manage these taxonomies. Adding a new category here makes it available as a filter on the public site.

---

## 4. Importing an updated workbook

When you receive a new version of `Global RP Directory.xlsx`:

1. Go to **Data Imports → Upload**.
2. Click **Choose file** and pick the `.xlsx` file.
3. Click **Upload**.
4. The system will inspect the workbook and stage every row in the `import_rows` table — preserving raw values.
5. After upload, go to **Data Imports → Reconciliation** to see:
   - Per worksheet: how many rows were expected, how many were imported, duplicates, internal-only, rejected.
   - The **Unaccounted** column should always be **0**. If it is not, an error occurred — review **Errors** tab.
6. Records remain in draft state by default — they will not appear publicly until you publish them.

### Manual fallback
If the PHP server cannot read Excel files (common on shared hosting), the upload form will show you a **Manual mode** message. It will ask you to:
1. Save the workbook to `admin/uploads/`.
2. Run the Python script `scripts/build_data.py` (via Hostinger SSH or Terminal).
3. Re-import the resulting SQL via phpMyAdmin.

The CMS will guide you through these steps with copy-paste instructions.

---

## 5. Managing clinical trials

Click **Clinical Trials** in the sidebar.

- **List**: search and filter 275 trials by NCT ID, title, sponsor, status.
- **Edit**: click any trial to update its fields (eligibility text, contact details, etc.).
- **Leads**: click the **Leads** tab to review 45 related trial leads — mark each as **Relevant**, **Not relevant**, or **Archived**.

**Safety reminder**: never publish trials as medical recommendations. The CMS displays a disclaimer on every trial page — keep it visible.

---

## 6. Research dashboard

Click **Research** for internal research views (these are **not** shown to public users):

- **Country coverage** — 250 countries with research status, contacts, candidates.
- **Maps search log** — 203 search-log rows showing how the directory was built.
- **Candidate review** — 598 candidate organisations awaiting review. Workflow: Unresolved → Investigating → Approved → Added → Rejected → Archived.
- **Previous research** — 74 archived research records for historical reference.

---

## 7. Content management

Click **Content** to manage:

- **Articles** — educational articles (e.g. "What is RP?", "Genetic testing guide").
- **Videos** — featured YouTube videos pulled from the RP Beyond Limits channel.
- **FAQs** — frequently asked questions.
- **Pages** — static site pages (e.g. About, Privacy, Accessibility statement).
- **Announcements** — temporary banner messages (e.g. "Site maintenance Sunday 02:00–04:00").

For each item:
1. Click **+ Add**.
2. Fill in the form (title, body, etc.).
3. Set **Status** to **Draft**, **Review**, **Published** or **Archived**.
4. Click **Save**.

---

## 8. Analytics

Click **Analytics** to see:

- **Page views**, **Directory searches**, **Zero-result searches** (last 7 days).
- **Resource views**, **Trial views**, **Outbound clicks** (by type).
- **Saved resources**, **New public users**.

Tabs:
- **Zero results** — searches that returned no results. Use this to **identify coverage gaps** — if many people search "RP support Tokyo" and find nothing, you know to add Tokyo resources.
- **Popular resources** — top 20 most-viewed entries.
- **Popular searches** — most-searched queries.

Use the date-range filter to focus on Today / 7 days / 30 days / 90 days / Custom.

---

## 9. Responding to support requests

1. Click **Support** in the sidebar.
2. Click any request to read the full message.
3. Reply via your own email client (the request shows the user's email).
4. Update the status:
   - **New** → **In Progress** → **Resolved** → **Closed**.
5. Click **Save**.

---

## 10. Managing users

Click **Users** to manage CMS administrator accounts.

- **Roles**:
  - **Owner** — you (full control).
  - **Editor** — can manage directory + content + trials.
  - **Reviewer** — can publish/archive (no editing).
  - **Support** — can respond to support requests only.
  - **Tech** — can manage imports + system + analytics.
- **Add a new user**: click **+ Add user** → enter email, name, role, temporary password → **Save**. The new user will sign in with the temporary password and be prompted to change it.
- **Suspend a user**: set **Is active** to **No**. They will not be able to sign in.
- **You cannot demote yourself** or remove the last owner — this protects against accidental lockout.

---

## 11. Settings

Click **Settings** for three tabs:

### Site settings
- Site name, tagline, contact email
- YouTube channel ID (for video sync)
- Maintenance message (shows as a banner across the top of the site)
- Homepage hero title and subtitle
- Default country (controls initial location-aware directory preview)
- Review interval (days before stale records are flagged for re-review)

### Feature flags
Toggle on/off:
- Affiliate catalogue
- AI assistant
- Clinical trial explorer
- Site announcements
- Video notifications
- Promotional areas
- Subscriptions

### Announcements
Quick link to the Announcements content manager.

---

## 12. Audit log

Click **Audit Log** to see a history of every material change made in the CMS:

- who did it (email)
- what action (publish, edit, import, etc.)
- which record
- when (timestamp)
- before/after values (where applicable)

Use this for accountability and to track down unexpected changes.

---

## 13. System status

Click **System Status** for:

- Application version
- Database connection status
- Record counts (directory, trials, etc.)
- Latest import batch info
- Cron configuration instructions (with copy-paste cron commands)
- Backup instructions (file + database)

---

## 14. Common tasks cheat sheet

| Task | Where |
|------|-------|
| Add a new directory resource | Directory → + Add resource |
| Publish a draft resource | Directory → tick → Publish |
| Mark as homepage featured | Directory → tick → Mark as featured |
| Add a category | Directory → Categories → + Add |
| Import updated workbook | Data Imports → Upload |
| View import errors | Data Imports → Errors tab |
| Add educational article | Content → Articles → + Add |
| Reply to support email | Support → click request |
| Toggle affiliate catalogue | Settings → Features |
| Set maintenance banner | Settings → Site → Maintenance message |
| View zero-result searches | Analytics → Zero results tab |
| See who edited a record | Audit Log → filter by record_id |
| Add a CMS admin user | Users → + Add user |

---

## 15. If something goes wrong

### Public site is broken
1. Check if the database is up: go to **System Status**. If "DB connection" is red, contact Hostinger support (it's usually a temporary glitch).
2. Check for maintenance message: go to **Settings → Site** — clear the **Maintenance message** field if set.
3. If only one page is broken, check **Audit Log** for recent changes.

### CMS login fails
1. Wait 15 minutes — too many failed attempts will lock you out temporarily.
2. If you forgot your password, contact Hostinger support to reset it via the database, or ask another Owner to add a new account for you.

### Search returns no results
1. Check **System Status** — is the database connected?
2. Check **Data Imports → Reconciliation** — was the latest import successful?
3. Check **Analytics → Zero results** — is this a real coverage gap, or a search bug?

### Import errors
1. Go to **Data Imports → Errors**.
2. Each error shows: worksheet, Excel row number, the raw JSON of the row, the rejection reason.
3. Fix the source workbook (e.g. add a missing country), then re-upload.

---

## 16. Privacy & safety reminders

- **Never publish** OCR text, camera content, personal notes, or medical diagnosis information.
- **Always verify** directory contact details with the provider before publishing.
- **Never recommend** clinical trials as medical advice — the disclaimer is mandatory.
- **Backup before imports** — use the System Status page to learn how.
- **Audit log is your friend** — review it weekly to catch mistakes early.

---

## 17. Getting help

- **In-app help**: each CMS page has helpful hints and tooltips.
- **System Status page**: shows cron commands, backup instructions, and DB health.
- **This manual**: `/docs/OWNER-MANUAL.md` (always accessible via File Manager).
- **Deployment guide**: `/docs/INSTALL.md` for technical setup.
- **Hostinger support**: 24/7 live chat for hosting issues (DB, SSL, cron).

You do not need to be technical to operate this system. The CMS is designed for non-technical owners — every routine task has a UI button. Coding is only needed if you want to change the design or add custom features, which is handled separately by a developer.
