<?php
/**
 * CMS — Source manager
 *
 * GET  /admin/sources.php                  — list sources with usage counts
 * GET  /admin/sources.php?edit=N           — edit form
 * POST                                      — create/update source + audit
 *
 * Permission: directory.edit
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('directory.edit');

$userId = (int)(Auth::user()['id'] ?? 0);
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$errors = [];
$flash  = $_GET['flash'] ?? '';

// ---------- POST handler ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  Auth::requireCsrf();
  $id = (int)($_POST['id'] ?? 0);
  $data = [
    'name'                => trim($_POST['name'] ?? ''),
    'url'                 => trim($_POST['url'] ?? ''),
    'type'                => trim($_POST['type'] ?? ''),
    'verification_source' => trim($_POST['verification_source'] ?? ''),
    'evidence_status'     => trim($_POST['evidence_status'] ?? ''),
    'checked_date'        => trim($_POST['checked_date'] ?? '') ?: null,
    'link_status'         => in_array($_POST['link_status'] ?? '', ['ok','broken','unknown'], true) ? $_POST['link_status'] : 'unknown',
    'is_active'           => isset($_POST['is_active']) ? 1 : 0,
    'notes'               => trim($_POST['notes'] ?? ''),
  ];
  if ($data['name'] === '') $errors[] = 'Name is required.';

  if (!$errors) {
    try {
      if ($id > 0) {
        $before = json_encode(DB::one("SELECT * FROM sources WHERE id=?", [$id]), JSON_UNESCAPED_UNICODE);
        DB::pdo()->prepare(
          "UPDATE sources SET name=?, url=?, type=?, verification_source=?, evidence_status=?, checked_date=?, link_status=?, is_active=?, notes=? WHERE id=?"
        )->execute(array_values($data) + [$id]);
        Auth::audit($userId, 'source_edit', 'sources', (string)$id, $before, json_encode($data, JSON_UNESCAPED_UNICODE));
      } else {
        DB::pdo()->prepare(
          "INSERT INTO sources (name, url, type, verification_source, evidence_status, checked_date, link_status, is_active, notes)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute(array_values($data));
        $id = (int)DB::pdo()->lastInsertId();
        Auth::audit($userId, 'source_create', 'sources', (string)$id, null, json_encode($data, JSON_UNESCAPED_UNICODE));
      }
      redirect('/admin/sources.php?flash=' . urlencode('Saved.') . ($editId ? '&edit=' . $editId : ''));
    } catch (\Throwable $e) {
      $errors[] = 'Could not save. ' . (getenv('RPBL_DEBUG') ? e($e->getMessage()) : '');
    }
  }
}

// ---------- Load list + (optionally) edit row ----------
try {
  $rows = DB::all(
    "SELECT s.*,
            (SELECT COUNT(*) FROM directory_entry_sources des WHERE des.source_id=s.id) AS entry_count
     FROM sources s
     ORDER BY s.created_at DESC
     LIMIT 500"
  );
} catch (\Throwable $e) { $rows = []; }

$editing = null;
if ($editId > 0) {
  $editing = DB::one("SELECT * FROM sources WHERE id=?", [$editId]);
}
if (($_POST['action'] ?? '') === 'edit_attempt' && $errors) {
  // Preserve form on error
  $editing = $_POST;
}

$cms = new CMSLayout('Sources', 'directory', 'directory');
echo $cms->header();
?>
<div class="page-header">
  <h1>Sources</h1>
  <div class="actions">
    <a class="btn <?php echo $editing ? 'btn-ghost' : 'btn-primary'; ?>" href="/admin/sources.php<?php echo $editing ? '' : '?edit=new'; ?>"><?php echo $editing ? 'Cancel edit' : '+ Add source'; ?></a>
  </div>
</div>

<?php if ($flash): ?><div class="alert alert-success" role="status"><?php echo e($flash); ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert alert-error" role="alert"><strong>Please fix:</strong><ul style="margin:var(--sp-1) 0 0;padding-left:1.2em"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<?php if ($editing || $editId === 0 && isset($_GET['edit'])): $v = $editing ?: []; ?>
  <form method="post" class="card">
    <input type="hidden" name="csrf" value="<?php echo Auth::csrfToken(); ?>">
    <input type="hidden" name="id" value="<?php echo (int)($v['id'] ?? 0); ?>">
    <h2 style="margin-top:0"><?php echo isset($v['id']) && $v['id'] ? 'Edit source' : 'New source'; ?></h2>
    <div class="form-row">
      <div class="form-group">
        <label for="name">Name <span class="req">*</span></label>
        <input id="name" name="name" value="<?php echo e($v['name'] ?? ''); ?>" required>
      </div>
      <div class="form-group">
        <label for="type">Type</label>
        <input id="type" name="type" value="<?php echo e($v['type'] ?? ''); ?>" maxlength="80" placeholder="website, registry, GP listing…">
      </div>
    </div>
    <div class="form-group">
      <label for="url">URL</label>
      <input id="url" name="url" type="url" value="<?php echo e($v['url'] ?? ''); ?>">
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="verification_source">Verification source</label>
        <input id="verification_source" name="verification_source" value="<?php echo e($v['verification_source'] ?? ''); ?>" maxlength="190">
      </div>
      <div class="form-group">
        <label for="evidence_status">Evidence status</label>
        <input id="evidence_status" name="evidence_status" value="<?php echo e($v['evidence_status'] ?? ''); ?>" maxlength="190">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="checked_date">Checked date</label>
        <input id="checked_date" name="checked_date" type="date" value="<?php echo e($v['checked_date'] ?? ''); ?>">
      </div>
      <div class="form-group">
        <label for="link_status">Link status</label>
        <select id="link_status" name="link_status">
          <?php foreach (['ok'=>'OK','broken'=>'Broken','unknown'=>'Unknown'] as $k=>$l): ?>
            <option value="<?php echo $k; ?>"<?php echo ($v['link_status'] ?? 'unknown')===$k?' selected':''; ?>><?php echo $l; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label for="notes">Notes</label>
      <textarea id="notes" name="notes" rows="3"><?php echo e($v['notes'] ?? ''); ?></textarea>
    </div>
    <div class="form-group">
      <label for="is_active" style="font-weight:400"><input type="checkbox" id="is_active" name="is_active" value="1"<?php echo (int)($v['is_active'] ?? 1) ? ' checked' : ''; ?>> Active</label>
    </div>
    <p style="display:flex;gap:var(--sp-2)">
      <button class="btn btn-primary" type="submit">Save</button>
      <a class="btn btn-ghost" href="/admin/sources.php">Cancel</a>
    </p>
  </form>
<?php endif; ?>

<h2>All sources</h2>
<div class="table-wrap">
  <table class="data">
    <thead><tr><th>ID</th><th>Name</th><th>Type</th><th>URL</th><th>Link</th><th>Active</th><th>Entries</th><th>Checked</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="num"><?php echo (int)$r['id']; ?></td>
        <td class="wrap"><?php echo e($r['name']); ?></td>
        <td class="nowrap"><?php echo e($r['type']); ?></td>
        <td class="wrap"><?php if ($r['url']): ?><a href="<?php echo e($r['url']); ?>" target="_blank" rel="noopener"><?php echo e(mb_strlen($r['url']) > 60 ? mb_substr($r['url'],0,60).'…' : $r['url']); ?></a><?php endif; ?></td>
        <td class="nowrap"><span class="badge badge-<?php echo $r['link_status']==='ok'?'success':($r['link_status']==='broken'?'error':'neutral'); ?>"><?php echo e($r['link_status']); ?></span></td>
        <td class="nowrap"><?php echo (int)$r['is_active'] ? '<span class="badge badge-success">on</span>' : '<span class="badge badge-neutral">off</span>'; ?></td>
        <td class="num"><?php echo number_format((int)$r['entry_count']); ?></td>
        <td class="nowrap"><?php echo e($r['checked_date']); ?></td>
        <td class="nowrap"><a class="btn btn-sm btn-secondary" href="/admin/sources.php?edit=<?php echo (int)$r['id']; ?>">Edit</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted">No sources yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php
echo $cms->footer();
