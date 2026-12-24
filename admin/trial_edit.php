<?php
/**
 * CMS — Clinical trial detail editor
 *
 * GET  /admin/trial_edit.php?nct=NCT1234   — load trial, populate form
 * POST                                      — update trial fields (sites are read-only)
 *
 * Permission: trials.edit
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('trials.edit');

$nct = trim($_GET['nct'] ?? '');
$userId = (int)(Auth::user()['id'] ?? 0);
$errors = [];
$flash  = $_GET['flash'] ?? '';

if ($nct === '') {
  echo '<main class="state"><h1>No trial specified</h1><p>Please open a trial from the <a href="/admin/trials.php">trials list</a>.</p></main>';
  exit;
}

$trial = DB::one("SELECT * FROM clinical_trials WHERE nct_id=?", [$nct]);
if (!$trial) {
  http_response_code(404);
  echo '<main class="state"><h1>Not found</h1><p>No trial with NCT ID <code>' . e($nct) . '</code>.</p><p><a class="btn btn-primary" href="/admin/trials.php">Back to trials</a></p></main>';
  exit;
}

// ---------- POST handler ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  Auth::requireCsrf();
  $fields = ['overall_status','study_title','study_type','phase','lead_sponsor','conditions','interventions',
             'central_contact','public_email','public_phone','minimum_age','maximum_age','sex',
             'registry_url','eligibility_text'];
  $dateFields = ['registry_update','checked_date'];

  $data = [];
  foreach ($fields as $f) $data[$f] = trim((string)($_POST[$f] ?? ''));
  foreach ($dateFields as $f) $data[$f] = trim((string)($_POST[$f] ?? '')) ?: null;
  $data['publication_status'] = in_array($_POST['publication_status'] ?? '', ['draft','review','published','archived'], true)
    ? $_POST['publication_status'] : $trial['publication_status'];

  // "Save & publish" support
  $saveAction = $_POST['save_action'] ?? 'save';
  if ($saveAction === 'publish') $data['publication_status'] = 'published';

  // Minimal validation: trial must have a title
  if ($data['study_title'] === '') $errors[] = 'Study title is required.';
  if (!filter_var($data['public_email'], FILTER_VALIDATE_EMAIL) && $data['public_email'] !== '') {
    $errors[] = 'Public email is not a valid address (or leave blank).';
  }

  if (!$errors) {
    try {
      $before = json_encode($trial, JSON_UNESCAPED_UNICODE);
      $cols = array_merge($fields, $dateFields, ['publication_status']);
      $setClause = implode(', ', array_map(fn($c) => "$c=?", $cols));
      $params = array_map(fn($c) => $data[$c] ?? null, $cols);
      $params[] = $nct;
      DB::pdo()->prepare("UPDATE clinical_trials SET $setClause, updated_at=NOW() WHERE nct_id=?")->execute($params);
      $after = json_encode(DB::one("SELECT * FROM clinical_trials WHERE nct_id=?", [$nct]), JSON_UNESCAPED_UNICODE);
      Auth::audit($userId, 'trial_edit', 'clinical_trials', $nct, $before, $after);
      $flashMsg = $saveAction === 'publish' ? 'Saved and published.' : 'Saved.';
      redirect('/admin/trial_edit.php?nct=' . urlencode($nct) . '&flash=' . urlencode($flashMsg));
    } catch (\Throwable $e) {
      $errors[] = 'Could not save trial. ' . (getenv('RPBL_DEBUG') ? e($e->getMessage()) : 'Please try again.');
    }
  }
  $trial = array_merge($trial, $data);
}

// ---------- Load sites for read-only display ----------
$sites = DB::all("SELECT * FROM clinical_trial_sites WHERE nct_id=? ORDER BY country, city, facility", [$nct]);

$cms = new CMSLayout('Trial: ' . $nct, 'trials', 'trials');
echo $cms->header();
?>
<div class="page-header">
  <h1>Edit trial <small style="color:var(--text-muted);font-weight:400"><?php echo e($nct); ?></small></h1>
  <div class="actions">
    <a class="btn btn-ghost" href="/admin/trials.php">← Back to trials</a>
    <a class="btn btn-secondary" href="/discover/trials/<?php echo e($nct); ?>" target="_blank" rel="noopener">View on site</a>
  </div>
</div>

<?php if ($flash): ?><div class="alert alert-success" role="status"><?php echo e($flash); ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert alert-error" role="alert"><strong>Please fix:</strong><ul style="margin:var(--sp-1) 0 0;padding-left:1.2em"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<form method="post">
<input type="hidden" name="csrf" value="<?php echo Auth::csrfToken(); ?>">
<input type="hidden" name="save_action" id="save_action" value="save">

<fieldset class="fieldset">
  <legend class="legend">Identity &amp; status</legend>
  <div class="form-row">
    <div class="form-group">
      <label for="overall_status">Overall status</label>
      <input id="overall_status" name="overall_status" value="<?php echo e($trial['overall_status']); ?>" maxlength="80">
    </div>
    <div class="form-group">
      <label for="phase">Phase</label>
      <input id="phase" name="phase" value="<?php echo e($trial['phase']); ?>" maxlength="40">
    </div>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="study_type">Study type</label>
      <input id="study_type" name="study_type" value="<?php echo e($trial['study_type']); ?>" maxlength="60">
    </div>
    <div class="form-group">
      <label for="publication_status">Publication status</label>
      <select id="publication_status" name="publication_status">
        <?php foreach (['draft','review','published','archived'] as $s): ?>
          <option value="<?php echo $s; ?>"<?php echo $trial['publication_status']===$s?' selected':''; ?>><?php echo ucfirst($s); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="form-group">
    <label for="study_title">Study title</label>
    <textarea id="study_title" name="study_title" rows="2"><?php echo e($trial['study_title']); ?></textarea>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="lead_sponsor">Lead sponsor</label>
      <input id="lead_sponsor" name="lead_sponsor" value="<?php echo e($trial['lead_sponsor']); ?>" maxlength="255">
    </div>
    <div class="form-group">
      <label for="central_contact">Central contact</label>
      <input id="central_contact" name="central_contact" value="<?php echo e($trial['central_contact']); ?>" maxlength="255">
    </div>
  </div>
</fieldset>

<fieldset class="fieldset">
  <legend class="legend">Conditions &amp; interventions</legend>
  <div class="form-group">
    <label for="conditions">Conditions</label>
    <textarea id="conditions" name="conditions" rows="3"><?php echo e($trial['conditions']); ?></textarea>
  </div>
  <div class="form-group">
    <label for="interventions">Interventions</label>
    <textarea id="interventions" name="interventions" rows="3"><?php echo e($trial['interventions']); ?></textarea>
  </div>
  <div class="form-group">
    <label for="eligibility_text">Eligibility text</label>
    <textarea id="eligibility_text" name="eligibility_text" rows="4"><?php echo e($trial['eligibility_text']); ?></textarea>
  </div>
</fieldset>

<fieldset class="fieldset">
  <legend class="legend">Eligibility &amp; demographics</legend>
  <div class="form-row">
    <div class="form-group">
      <label for="minimum_age">Minimum age</label>
      <input id="minimum_age" name="minimum_age" value="<?php echo e($trial['minimum_age']); ?>" maxlength="40">
    </div>
    <div class="form-group">
      <label for="maximum_age">Maximum age</label>
      <input id="maximum_age" name="maximum_age" value="<?php echo e($trial['maximum_age']); ?>" maxlength="40">
    </div>
  </div>
  <div class="form-group">
    <label for="sex">Sex</label>
    <input id="sex" name="sex" value="<?php echo e($trial['sex']); ?>" maxlength="20">
  </div>
</fieldset>

<fieldset class="fieldset">
  <legend class="legend">Contact &amp; registry</legend>
  <div class="form-row">
    <div class="form-group">
      <label for="public_email">Public email</label>
      <input id="public_email" name="public_email" type="email" value="<?php echo e($trial['public_email']); ?>" maxlength="255">
    </div>
    <div class="form-group">
      <label for="public_phone">Public phone</label>
      <input id="public_phone" name="public_phone" value="<?php echo e($trial['public_phone']); ?>" maxlength="120">
    </div>
  </div>
  <div class="form-group">
    <label for="registry_url">Registry URL</label>
    <input id="registry_url" name="registry_url" type="url" value="<?php echo e($trial['registry_url']); ?>">
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="registry_update">Registry update date</label>
      <input id="registry_update" name="registry_update" type="date" value="<?php echo e($trial['registry_update']); ?>">
    </div>
    <div class="form-group">
      <label for="checked_date">Checked date</label>
      <input id="checked_date" name="checked_date" type="date" value="<?php echo e($trial['checked_date']); ?>">
    </div>
  </div>
</fieldset>

<p style="display:flex;gap:var(--sp-2);flex-wrap:wrap">
  <button class="btn btn-primary" type="submit" onclick="document.getElementById('save_action').value='save'; return true;">Save</button>
  <?php if (Auth::can('trials.publish')): ?>
    <button class="btn btn-secondary" type="submit" onclick="document.getElementById('save_action').value='publish'; return true;">Save &amp; publish</button>
  <?php endif; ?>
  <a class="btn btn-ghost" href="/admin/trials.php">Cancel</a>
</p>
</form>

<h2>Trial sites <small style="color:var(--text-muted);font-weight:400">(read-only)</small></h2>
<p class="text-muted" style="font-size:0.88rem">Sites are managed via the workbook import. To change a site, re-import the Trial Site Contacts worksheet.</p>
<div class="table-wrap">
  <table class="data">
    <thead><tr><th>Country</th><th>City</th><th>Facility</th><th>Status</th><th>Contact</th><th>Email</th><th>Phone</th></tr></thead>
    <tbody>
    <?php foreach ($sites as $s): ?>
      <tr>
        <td class="nowrap"><?php echo e($s['country']); ?></td>
        <td class="nowrap"><?php echo e($s['city']); ?></td>
        <td class="wrap"><?php echo e($s['facility']); ?></td>
        <td class="nowrap"><?php echo e($s['site_status']); ?></td>
        <td class="wrap"><?php echo e($s['contact_name']); ?></td>
        <td class="wrap"><?php echo e($s['contact_email']); ?></td>
        <td class="nowrap"><?php echo e($s['contact_phone']); ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$sites): ?><tr><td colspan="7" class="text-center text-muted">No site contacts recorded for this trial.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php
echo $cms->footer();
