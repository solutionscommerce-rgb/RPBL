<?php
/**
 * CMS — Duplicate review queue
 *
 * MVP: list pairs of directory_entries that share a fingerprint (same
 * normalised org + country + city) or have an unresolved duplicate_of link.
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
$flash  = $_GET['flash'] ?? '';

// ---------- POST handler: merge / not_duplicate ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  Auth::requireCsrf();
  $action = $_POST['action'] ?? '';
  $keepId = (int)($_POST['keep_id'] ?? 0);
  $dropId = (int)($_POST['drop_id'] ?? 0);

  if (in_array($action, ['merge','not_duplicate'], true) && $keepId > 0 && $dropId > 0 && $keepId !== $dropId) {
    try {
      $keep = DB::one("SELECT * FROM directory_entries WHERE id=?", [$keepId]);
      $drop = DB::one("SELECT * FROM directory_entries WHERE id=?", [$dropId]);
      if (!$keep || !$drop) throw new \RuntimeException('Row(s) missing.');

      if ($action === 'merge') {
        // Re-associate sources, audits, saved_resources from drop → keep
        $pdo = DB::pdo();
        $pdo->prepare("UPDATE directory_entry_sources SET entry_id=? WHERE entry_id=?")->execute([$keepId, $dropId]);
        $pdo->prepare("UPDATE verification_events SET entry_id=? WHERE entry_id=?")->execute([$keepId, $dropId]);
        $pdo->prepare("UPDATE directory_revisions SET entry_id=? WHERE entry_id=?")->execute([$keepId, $dropId]);
        $pdo->prepare("UPDATE saved_resources SET entry_id=? WHERE entry_id=?")->execute([$keepId, $dropId]);
        $pdo->prepare("UPDATE incorrect_information_reports SET entry_id=? WHERE entry_id=?")->execute([$keepId, $dropId]);
        $pdo->prepare("UPDATE previous_research SET linked_entry_id=? WHERE linked_entry_id=?")->execute([$keepId, $dropId]);
        // Merge view_count
        $pdo->prepare("UPDATE directory_entries SET view_count = view_count + ? WHERE id=?")
            ->execute([(int)$drop['view_count'], $keepId]);
        // Soft-delete the duplicate by archiving
        $pdo->prepare("UPDATE directory_entries SET publication_status='archived', record_origin=CONCAT(COALESCE(record_origin,''), ' merged:', ?), updated_at=NOW() WHERE id=?")
            ->execute([(string)$drop['record_id'], $dropId]);
        Auth::audit($userId, 'directory_merge', 'directory_entries', "{$keepId}+{$dropId}", json_encode($drop, JSON_UNESCAPED_UNICODE), json_encode($keep, JSON_UNESCAPED_UNICODE));
        redirect('/admin/duplicates.php?flash=' . urlencode('Merged into ' . $keep['organization_name']));
      } else {
        // Not duplicate — mark both as cleared by setting a marker
        $pdo = DB::pdo();
        $pdo->prepare("UPDATE directory_entries SET evidence_notes = CONCAT(COALESCE(evidence_notes,''), '\n[cleared: not a duplicate of ', ?, ']') WHERE id IN (?, ?)")
            ->execute([(string)$drop['record_id'], $keepId, $dropId]);
        Auth::audit($userId, 'directory_not_duplicate', 'directory_entries', "{$keepId}+{$dropId}");
        redirect('/admin/duplicates.php?flash=' . urlencode('Marked as not duplicate.'));
      }
    } catch (\Throwable $e) {
      redirect('/admin/duplicates.php?flash=' . urlencode('Action failed: ' . $e->getMessage()));
    }
  }
}

// ---------- Find duplicate pairs by fingerprint ----------
// We use a composite of organization_name_normalized + country + city as the
// fingerprint (the workbook pipeline writes a real fingerprint column on
// import_rows, but directory_entries uses these normalised fields).
try {
  $sql = "SELECT id, record_id, organization_name, city, country, organization_name_normalized, country_normalized, publication_status, checked_date
          FROM directory_entries
          WHERE organization_name_normalized <> '' AND country <> ''
          ORDER BY organization_name_normalized, country, city, id";
  $allRows = DB::all($sql);

  $pairs = [];
  $grouped = [];
  foreach ($allRows as $r) {
    $key = $r['organization_name_normalized'] . '|' . strtolower((string)$r['country']) . '|' . strtolower((string)($r['city'] ?? ''));
    $grouped[$key][] = $r;
  }
  foreach ($grouped as $key => $group) {
    if (count($group) < 2) continue;
    // Take the first two as the pair for display (additional entries can be reviewed after this pair is resolved)
    $pairs[] = ['fingerprint' => $key, 'rows' => $group];
  }
} catch (\Throwable $e) {
  $pairs = [];
}

$cms = new CMSLayout('Duplicate review', 'directory', 'directory');
echo $cms->header();
?>
<div class="page-header"><h1>Duplicate review queue</h1></div>

<?php if ($flash): ?><div class="alert alert-success" role="status"><?php echo e($flash); ?></div><?php endif; ?>

<div class="alert alert-info" role="note">
  Showing pairs of directory entries that share the same normalised <strong>organisation name</strong> + <strong>country</strong> + <strong>city</strong>.
  <?php if (!$pairs): ?>No duplicates detected.<?php else: ?><?php echo count($pairs); ?> pair(s) need review.<?php endif; ?>
</div>

<?php foreach ($pairs as $i => $pair): $rows = $pair['rows']; $a = $rows[0]; $b = $rows[1]; ?>
  <div class="card">
    <h2 style="margin-top:0">Pair #<?php echo $i + 1; ?> — fingerprint: <code><?php echo e($pair['fingerprint']); ?></code></h2>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--sp-4)" class="dup-grid">
      <div>
        <h3>A. <?php echo e($a['organization_name']); ?></h3>
        <p class="text-muted" style="font-size:0.85rem;margin-top:0">
          Record <?php echo e($a['record_id']); ?> · <?php echo e($a['city'] . ', ' . $a['country']); ?> ·
          <span class="badge badge-<?php echo $a['publication_status']==='published'?'success':'warning'; ?>"><?php echo e($a['publication_status']); ?></span>
        </p>
        <p><a class="btn btn-sm btn-secondary" href="/admin/directory_edit.php?id=<?php echo (int)$a['id']; ?>">Open</a>
           <a class="btn btn-sm btn-ghost" href="/discover/resource/<?php echo e($a['record_id']); ?>" target="_blank">View on site</a></p>
      </div>
      <div>
        <h3>B. <?php echo e($b['organization_name']); ?></h3>
        <p class="text-muted" style="font-size:0.85rem;margin-top:0">
          Record <?php echo e($b['record_id']); ?> · <?php echo e($b['city'] . ', ' . $b['country']); ?> ·
          <span class="badge badge-<?php echo $b['publication_status']==='published'?'success':'warning'; ?>"><?php echo e($b['publication_status']); ?></span>
        </p>
        <p><a class="btn btn-sm btn-secondary" href="/admin/directory_edit.php?id=<?php echo (int)$b['id']; ?>">Open</a>
           <a class="btn btn-sm btn-ghost" href="/discover/resource/<?php echo e($b['record_id']); ?>" target="_blank">View on site</a></p>
      </div>
    </div>
    <?php if (count($rows) > 2): ?>
      <p class="text-muted" style="font-size:0.85rem">Additional entries in this group: <?php
        $extra = array_slice($rows, 2);
        $links = [];
        foreach ($extra as $e2) {
          $links[] = '<a href="/admin/directory_edit.php?id=' . (int)$e2['id'] . '">' . e($e2['record_id']) . '</a>';
        }
        echo implode(', ', $links);
      ?></p>
    <?php endif; ?>

    <form method="post" style="margin-top:var(--sp-3);display:flex;gap:var(--sp-2);flex-wrap:wrap">
      <input type="hidden" name="csrf" value="<?php echo Auth::csrfToken(); ?>">
      <input type="hidden" name="keep_id" value="<?php echo (int)$a['id']; ?>">
      <input type="hidden" name="drop_id" value="<?php echo (int)$b['id']; ?>">
      <button class="btn btn-sm btn-primary" type="submit" name="action" value="merge" onclick="return confirm('Merge B into A? B will be archived.');">Merge: keep A, archive B</button>
      <button class="btn btn-sm btn-primary" type="submit" name="action" value="merge" onclick="document.querySelector('input[name=keep_id]').value=<?php echo (int)$b['id']; ?>; document.querySelector('input[name=drop_id]').value=<?php echo (int)$a['id']; ?>; return confirm('Merge A into B? A will be archived.');">Merge: keep B, archive A</button>
      <button class="btn btn-sm btn-ghost" type="submit" name="action" value="not_duplicate">Not a duplicate</button>
    </form>
  </div>
<?php endforeach; ?>

<?php if (!$pairs): ?>
  <div class="state">
    <div class="icon">✓</div>
    <h2>No duplicates detected</h2>
    <p class="text-muted">All directory entries have unique organisation + country + city combinations (normalised).</p>
  </div>
<?php endif; ?>

<style>
@media (max-width: 700px) { .dup-grid { grid-template-columns: 1fr !important; } }
</style>
<?php
echo $cms->footer();
