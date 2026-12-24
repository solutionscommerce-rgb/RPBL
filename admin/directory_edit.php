<?php
/**
 * CMS — Directory resource editor (create/update)
 *
 * GET  /admin/directory_edit.php           — new entry form
 * GET  /admin/directory_edit.php?id=N      — edit existing entry
 * POST                                      — validate, normalize, persist + revision + audit
 *
 * Permission: directory.edit for existing, directory.create for new.
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isNew = ($id === 0);
Auth::requirePermission($isNew ? 'directory.create' : 'directory.edit');

$userId = (int)(Auth::user()['id'] ?? 0);
$errors = [];
$flash  = $_GET['flash'] ?? '';

// ---------- Columns we manage (37 total, minus generated id/timestamps) ----------
$STR_FIELDS = [
  'record_id','slug','region','country','country_normalized','state_province','city',
  'parent_organization','branch_location','organization_name','organization_name_normalized',
  'provider_group','source_category','provider_type','maps_category',
  'rp_relevance','services','public_email','public_email_normalized',
  'public_phone','public_phone_normalized','public_whatsapp','public_address','postcode',
  'website','appointment_url','google_maps_url','hours','accessibility','service_area',
  'profile_status','discovery_source','verification_source','primary_source_url',
  'evidence_status','confidence','evidence_notes','department_contacts','record_origin',
];
$DATE_FIELDS = ['checked_date'];
$ENUM_STATUS = ['draft','review','published','archived'];

// ---------- Helpers ----------
function normalize_country(string $s): string {
  $s = trim($s);
  if ($s === '') return '';
  // Map common variants to canonical names (very small set, expandable)
  $map = [
    'usa' => 'United States', 'u.s.a' => 'United States', 'u.s.' => 'United States',
    'uk' => 'United Kingdom', 'u.k.' => 'United Kingdom', 'great britain' => 'United Kingdom',
    'uae' => 'United Arab Emirates',
  ];
  $lower = strtolower($s);
  return $map[$lower] ?? $s;
}
function normalize_email(string $s): string {
  return trim(strtolower($s));
}
function normalize_phone(string $s): string {
  // Strip everything except digits and leading +
  $s = trim($s);
  if ($s === '') return '';
  $plus = str_starts_with($s, '+') ? '+' : '';
  $digits = preg_replace('/[^0-9]/', '', $s);
  return $digits === '' ? '' : $plus . $digits;
}
function normalize_website(string $s): string {
  $s = trim($s);
  if ($s === '') return '';
  if (!preg_match('#^https?://#i', $s)) $s = 'https://' . $s;
  return $s;
}
function normalize_org_name(string $s): string {
  $s = trim($s);
  // Lowercase, collapse whitespace, strip punctuation for fingerprint-style match key
  $n = strtolower($s);
  $n = preg_replace('/[^\p{L}\p{N}\s]/u', '', $n);
  $n = preg_replace('/\s+/u', ' ', $n);
  return trim($n);
}
function slugify(string $s): string {
  $s = strtolower(trim($s));
  $s = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $s);
  $s = preg_replace('/[\s_-]+/u', '-', $s);
  $s = trim($s, '-');
  return $s ?: 'entry';
}

// ---------- Load existing (for GET + before-snapshot for POST) ----------
$entry = null;
if (!$isNew) {
  $entry = DB::one("SELECT * FROM directory_entries WHERE id=?", [$id]);
  if (!$entry) {
    http_response_code(404);
    echo '<main class="state"><h1>Not found</h1><p>No directory entry with that ID.</p><p><a class="btn btn-primary" href="/admin/directory.php">Back to directory</a></p></main>';
    exit;
  }
}

// ---------- POST handler ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  Auth::requireCsrf();

  $data = [];
  foreach ($STR_FIELDS as $f) $data[$f] = trim((string)($_POST[$f] ?? ''));
  foreach ($DATE_FIELDS as $f) $data[$f] = trim((string)($_POST[$f] ?? '')) ?: null;
  $data['rating']        = $_POST['rating'] !== '' ? (float)$_POST['rating'] : null;
  $data['review_count']  = $_POST['review_count'] !== '' ? (int)$_POST['review_count'] : null;
  $data['publication_status'] = in_array($_POST['publication_status'] ?? '', $ENUM_STATUS, true)
    ? $_POST['publication_status'] : 'draft';
  $data['is_featured']   = isset($_POST['is_featured']) ? 1 : 0;

  // "Save & publish" button
  $saveAction = $_POST['save_action'] ?? 'save';
  if ($saveAction === 'publish') {
    $data['publication_status'] = 'published';
  }

  // ---- Validate ----
  if ($data['organization_name'] === '') $errors['organization_name'] = 'Organisation name is required.';
  if ($data['country'] === '') $errors['country'] = 'Country is required.';

  // ---- Normalize ----
  $data['country']               = normalize_country($data['country']);
  $data['country_normalized']    = normalize_org_name($data['country']);
  $data['organization_name_normalized'] = normalize_org_name($data['organization_name']);
  $data['public_email']          = normalize_email($data['public_email']);
  $data['public_email_normalized'] = $data['public_email'];
  $data['public_phone']          = normalize_phone($data['public_phone']);
  $data['public_phone_normalized'] = $data['public_phone'];
  $data['website']               = normalize_website($data['website']);
  $data['appointment_url']       = normalize_website($data['appointment_url']);
  $data['google_maps_url']       = $data['google_maps_url'] !== '' ? normalize_website($data['google_maps_url']) : '';

  // Slug: keep existing if user supplied one, else derive from org name + city + country
  if ($data['slug'] === '') {
    $base = slugify($data['organization_name'] . ' ' . $data['city'] . ' ' . $data['country']);
    $data['slug'] = $base;
  }
  // Record ID: auto-generate for new entries if not supplied
  if ($isNew && $data['record_id'] === '') {
    $data['record_id'] = 'RP-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
  }

  // ---- Check uniqueness of record_id + slug ----
  if (!$errors) {
    $dup = DB::one(
      "SELECT id FROM directory_entries WHERE (record_id=? OR slug=?) AND id<>? LIMIT 1",
      [$data['record_id'], $data['slug'], $id]
    );
    if ($dup) {
      $errors['record_id'] = 'Another entry already uses this record_id or slug. Please adjust.';
    }
  }

  if (!$errors) {
    try {
      $pdo = DB::pdo();
      $before = $entry ? json_encode($entry, JSON_UNESCAPED_UNICODE) : null;

      // Build column list dynamically (prepared placeholders)
      $cols = array_merge($STR_FIELDS, $DATE_FIELDS, ['rating','review_count','publication_status','is_featured']);
      $placeholders = implode(',', array_fill(0, count($cols), '?'));

      if ($isNew) {
        $colList = implode(',', $cols);
        $params  = array_map(fn($c) => $data[$c] ?? null, $cols);
        $stmt = $pdo->prepare("INSERT INTO directory_entries ($colList) VALUES ($placeholders)");
        $stmt->execute($params);
        $id = (int)$pdo->lastInsertId();
        $entry = DB::one("SELECT * FROM directory_entries WHERE id=?", [$id]);
        $after = json_encode($entry, JSON_UNESCAPED_UNICODE);
        Auth::audit($userId, 'directory_create', 'directory_entries', (string)$id, $before, $after);
        // First revision snapshot
        $pdo->prepare("INSERT INTO directory_revisions (entry_id, user_id, snapshot) VALUES (?, ?, ?)")
            ->execute([$id, $userId, $after]);
      } else {
        $setClause = implode(', ', array_map(fn($c) => "$c=?", $cols));
        $params = array_map(fn($c) => $data[$c] ?? null, $cols);
        $params[] = $id;
        $pdo->prepare("UPDATE directory_entries SET $setClause, updated_at=NOW() WHERE id=?")->execute($params);
        // Save revision snapshot (old row)
        $pdo->prepare("INSERT INTO directory_revisions (entry_id, user_id, snapshot) VALUES (?, ?, ?)")
            ->execute([$id, $userId, $before ?? '{}']);
        $entry = DB::one("SELECT * FROM directory_entries WHERE id=?", [$id]);
        $after = json_encode($entry, JSON_UNESCAPED_UNICODE);
        Auth::audit($userId, 'directory_edit', 'directory_entries', (string)$id, $before, $after);
      }

      // Verification event record (audit trail entry)
      if (!empty($data['checked_date']) || !empty($data['verification_source'])) {
        $pdo->prepare(
          "INSERT INTO verification_events (entry_id, verified_by, verification_source, evidence_status, notes, checked_date) "
          . "VALUES (?, ?, ?, ?, ?, ?)"
        )->execute([
          $id, $userId,
          $data['verification_source'] ?: null,
          $data['evidence_status'] ?: null,
          $data['evidence_notes'] ?: null,
          $data['checked_date'] ?: null,
        ]);
      }

      $flashMsg = $saveAction === 'publish' ? 'Saved and published.' : 'Saved.';
      redirect('/admin/directory_edit.php?id=' . $id . '&flash=' . urlencode($flashMsg));
    } catch (\Throwable $e) {
      $errors[] = 'Could not save entry. ' . (getenv('RPBL_DEBUG') ? e($e->getMessage()) : 'Please try again.');
    }
  }

  // On error, fall through to view with $data preserving user input
  $entry = $data;
}

// ---------- Build form values from $entry or empty defaults ----------
$v = [];
foreach ($STR_FIELDS as $f)       $v[$f] = $entry[$f] ?? '';
foreach ($DATE_FIELDS as $f)      $v[$f] = $entry[$f] ?? '';
$v['rating']              = $entry['rating'] ?? '';
$v['review_count']        = $entry['review_count'] ?? '';
$v['publication_status']  = $entry['publication_status'] ?? 'draft';
$v['is_featured']         = (int)($entry['is_featured'] ?? 0);

$cms = new CMSLayout(($isNew ? 'Add resource' : 'Edit resource'), 'directory', 'directory');
echo $cms->header();
?>
<div class="page-header">
  <h1><?php echo $isNew ? 'Add directory resource' : 'Edit: ' . e($v['organization_name']); ?></h1>
  <div class="actions">
    <a class="btn btn-ghost" href="/admin/directory.php">← Back to directory</a>
    <?php if (!$isNew): ?>
      <a class="btn btn-secondary" href="/discover/resource/<?php echo rawurlencode($v['record_id']); ?>" target="_blank" rel="noopener">View on site</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($flash): ?><div class="alert alert-success" role="status"><?php echo e($flash); ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert alert-error" role="alert"><strong>Please fix the following:</strong><ul style="margin:var(--sp-1) 0 0;padding-left:1.2em"><?php foreach ($errors as $k=>$err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<form method="post" id="entry-form">
<input type="hidden" name="csrf" value="<?php echo Auth::csrfToken(); ?>">
<input type="hidden" name="save_action" id="save_action" value="save">

<fieldset class="fieldset">
  <legend class="legend">Identity</legend>
  <div class="form-row">
    <div class="form-group">
      <label for="organization_name">Organisation name <span class="req">*</span></label>
      <input id="organization_name" name="organization_name" value="<?php echo e($v['organization_name']); ?>" required maxlength="255">
    </div>
    <div class="form-group">
      <label for="parent_organization">Parent organisation</label>
      <input id="parent_organization" name="parent_organization" value="<?php echo e($v['parent_organization']); ?>" maxlength="255">
    </div>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="branch_location">Branch / location label</label>
      <input id="branch_location" name="branch_location" value="<?php echo e($v['branch_location']); ?>" maxlength="255">
    </div>
    <div class="form-group">
      <label for="record_id">Record ID <span class="text-muted" style="font-weight:400">(unique)</span></label>
      <input id="record_id" name="record_id" value="<?php echo e($v['record_id']); ?>" maxlength="40">
      <p class="hint">Auto-generated for new entries if left blank.</p>
    </div>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="slug">Slug <span class="text-muted" style="font-weight:400">(URL fragment)</span></label>
      <input id="slug" name="slug" value="<?php echo e($v['slug']); ?>" maxlength="220">
      <p class="hint">Used in the public URL: /discover/resource/&lt;slug&gt;</p>
    </div>
    <div class="form-group">
      <label for="provider_group">Provider group</label>
      <input id="provider_group" name="provider_group" value="<?php echo e($v['provider_group']); ?>" maxlength="190" list="pg-list">
      <datalist id="pg-list"><?php foreach (DB::all("SELECT name FROM provider_groups ORDER BY name") as $g): ?><option value="<?php echo e($g['name']); ?>"><?php endforeach; ?></datalist>
    </div>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="provider_type">Provider type</label>
      <input id="provider_type" name="provider_type" value="<?php echo e($v['provider_type']); ?>" maxlength="190" list="pt-list">
      <datalist id="pt-list"><?php foreach (DB::all("SELECT name FROM provider_types ORDER BY name") as $g): ?><option value="<?php echo e($g['name']); ?>"><?php endforeach; ?></datalist>
    </div>
    <div class="form-group">
      <label for="source_category">Source category</label>
      <input id="source_category" name="source_category" value="<?php echo e($v['source_category']); ?>" maxlength="190" list="cat-list">
      <datalist id="cat-list"><?php foreach (DB::all("SELECT name FROM categories ORDER BY name") as $g): ?><option value="<?php echo e($g['name']); ?>"><?php endforeach; ?></datalist>
    </div>
  </div>
  <div class="form-group">
    <label for="maps_category">Maps category</label>
    <input id="maps_category" name="maps_category" value="<?php echo e($v['maps_category']); ?>" maxlength="190">
  </div>
  <div class="form-group">
    <label for="rp_relevance">RP relevance</label>
    <textarea id="rp_relevance" name="rp_relevance" rows="3"><?php echo e($v['rp_relevance']); ?></textarea>
  </div>
  <div class="form-group">
    <label for="services">Services</label>
    <textarea id="services" name="services" rows="3"><?php echo e($v['services']); ?></textarea>
  </div>
</fieldset>

<fieldset class="fieldset">
  <legend class="legend">Location</legend>
  <div class="form-row">
    <div class="form-group">
      <label for="country">Country <span class="req">*</span></label>
      <input id="country" name="country" value="<?php echo e($v['country']); ?>" required maxlength="190" list="country-list">
      <datalist id="country-list"><?php foreach (DB::all("SELECT name FROM countries ORDER BY name") as $c): ?><option value="<?php echo e($c['name']); ?>"><?php endforeach; ?></datalist>
    </div>
    <div class="form-group">
      <label for="region">Region</label>
      <input id="region" name="region" value="<?php echo e($v['region']); ?>" maxlength="80">
    </div>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="state_province">State / province</label>
      <input id="state_province" name="state_province" value="<?php echo e($v['state_province']); ?>" maxlength="190">
    </div>
    <div class="form-group">
      <label for="city">City</label>
      <input id="city" name="city" value="<?php echo e($v['city']); ?>" maxlength="190">
    </div>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="postcode">Postcode</label>
      <input id="postcode" name="postcode" value="<?php echo e($v['postcode']); ?>" maxlength="40">
    </div>
    <div class="form-group">
      <label for="public_address">Public address</label>
      <textarea id="public_address" name="public_address" rows="2"><?php echo e($v['public_address']); ?></textarea>
    </div>
  </div>
  <div class="form-group">
    <label for="service_area">Service area</label>
    <textarea id="service_area" name="service_area" rows="2"><?php echo e($v['service_area']); ?></textarea>
  </div>
</fieldset>

<fieldset class="fieldset">
  <legend class="legend">Contact</legend>
  <div class="form-row">
    <div class="form-group">
      <label for="public_email">Public email</label>
      <input id="public_email" name="public_email" type="email" value="<?php echo e($v['public_email']); ?>" maxlength="255">
    </div>
    <div class="form-group">
      <label for="public_phone">Public phone</label>
      <input id="public_phone" name="public_phone" value="<?php echo e($v['public_phone']); ?>" maxlength="120">
    </div>
  </div>
  <div class="form-group">
    <label for="public_whatsapp">WhatsApp</label>
    <input id="public_whatsapp" name="public_whatsapp" value="<?php echo e($v['public_whatsapp']); ?>" maxlength="120">
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="website">Website</label>
      <input id="website" name="website" type="url" value="<?php echo e($v['website']); ?>">
    </div>
    <div class="form-group">
      <label for="appointment_url">Appointment URL</label>
      <input id="appointment_url" name="appointment_url" type="url" value="<?php echo e($v['appointment_url']); ?>">
    </div>
  </div>
  <div class="form-group">
    <label for="google_maps_url">Google Maps URL</label>
    <input id="google_maps_url" name="google_maps_url" type="url" value="<?php echo e($v['google_maps_url']); ?>">
  </div>
  <div class="form-group">
    <label for="department_contacts">Department contacts</label>
    <textarea id="department_contacts" name="department_contacts" rows="3"><?php echo e($v['department_contacts']); ?></textarea>
  </div>
</fieldset>

<fieldset class="fieldset">
  <legend class="legend">Services &amp; accessibility</legend>
  <div class="form-group">
    <label for="hours">Hours</label>
    <textarea id="hours" name="hours" rows="2"><?php echo e($v['hours']); ?></textarea>
  </div>
  <div class="form-group">
    <label for="accessibility">Accessibility</label>
    <textarea id="accessibility" name="accessibility" rows="3"><?php echo e($v['accessibility']); ?></textarea>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="rating">Rating (0–5)</label>
      <input id="rating" name="rating" type="number" step="0.01" min="0" max="5" value="<?php echo e($v['rating']); ?>">
    </div>
    <div class="form-group">
      <label for="review_count">Review count</label>
      <input id="review_count" name="review_count" type="number" min="0" value="<?php echo e($v['review_count']); ?>">
    </div>
  </div>
</fieldset>

<fieldset class="fieldset">
  <legend class="legend">Sources &amp; evidence</legend>
  <div class="form-row">
    <div class="form-group">
      <label for="discovery_source">Discovery source</label>
      <input id="discovery_source" name="discovery_source" value="<?php echo e($v['discovery_source']); ?>" maxlength="255">
    </div>
    <div class="form-group">
      <label for="verification_source">Verification source</label>
      <input id="verification_source" name="verification_source" value="<?php echo e($v['verification_source']); ?>" maxlength="255">
    </div>
  </div>
  <div class="form-group">
    <label for="primary_source_url">Primary source URL</label>
    <input id="primary_source_url" name="primary_source_url" type="url" value="<?php echo e($v['primary_source_url']); ?>">
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="evidence_status">Evidence status</label>
      <input id="evidence_status" name="evidence_status" value="<?php echo e($v['evidence_status']); ?>" maxlength="190">
    </div>
    <div class="form-group">
      <label for="confidence">Confidence</label>
      <input id="confidence" name="confidence" value="<?php echo e($v['confidence']); ?>" maxlength="60">
    </div>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="checked_date">Checked date</label>
      <input id="checked_date" name="checked_date" type="date" value="<?php echo e($v['checked_date']); ?>">
    </div>
    <div class="form-group">
      <label for="profile_status">Profile status</label>
      <input id="profile_status" name="profile_status" value="<?php echo e($v['profile_status']); ?>" maxlength="80">
    </div>
  </div>
  <div class="form-group">
    <label for="evidence_notes">Evidence notes</label>
    <textarea id="evidence_notes" name="evidence_notes" rows="3"><?php echo e($v['evidence_notes']); ?></textarea>
  </div>
  <div class="form-group">
    <label for="record_origin">Record origin</label>
    <input id="record_origin" name="record_origin" value="<?php echo e($v['record_origin']); ?>" maxlength="190">
    <p class="hint">e.g. workbook_import, manual, web_research.</p>
  </div>
</fieldset>

<fieldset class="fieldset">
  <legend class="legend">Publication</legend>
  <div class="form-row">
    <div class="form-group">
      <label for="publication_status">Publication status</label>
      <select id="publication_status" name="publication_status">
        <?php foreach ($ENUM_STATUS as $s): ?>
          <option value="<?php echo $s; ?>"<?php echo $v['publication_status']===$s?' selected':''; ?>><?php echo ucfirst($s); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label for="is_featured">Featured</label>
      <label class="checkbox-line" style="display:flex;align-items:center;gap:var(--sp-2);font-weight:400;margin-top:var(--sp-3)">
        <input type="checkbox" id="is_featured" name="is_featured" value="1"<?php echo $v['is_featured']?' checked':''; ?>>
        <span>Display on homepage / featured section</span>
      </label>
    </div>
  </div>
</fieldset>

<p style="display:flex;gap:var(--sp-2);flex-wrap:wrap">
  <button class="btn btn-primary" type="submit" onclick="document.getElementById('save_action').value='save'; return true;">Save</button>
  <?php if (Auth::can('directory.publish')): ?>
    <button class="btn btn-secondary" type="submit" onclick="document.getElementById('save_action').value='publish'; return true;">Save &amp; publish</button>
  <?php endif; ?>
  <a class="btn btn-ghost" href="/admin/directory.php">Cancel</a>
</p>
</form>

<style>.checkbox-line input { width: auto; }</style>
<?php
echo $cms->footer();
