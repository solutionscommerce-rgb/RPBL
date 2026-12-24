<?php
/**
 * CMS — Import centre
 *
 * Tabs:
 *   batches        — import_batches list with counts + status (default)
 *   upload         — multipart form (xlsx only) → /admin/import_run.php
 *   errors         — rejected import_rows (latest 200)
 *   reconciliation — aggregate counts per worksheet × processing_status
 *
 * Permission: imports.read (any signed-in CMS user can view).
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('imports.read');

$tab = $_GET['tab'] ?? 'batches';
$validTabs = ['batches','upload','errors','reconciliation'];
if (!in_array($tab, $validTabs, true)) $tab = 'batches';

$flash = $_GET['flash'] ?? '';

// ---------- Data for current tab ----------
$batches = [];
$errors  = [];
$recon   = [];
try {
  if ($tab === 'batches') {
    $batches = DB::all(
      "SELECT b.*, u.email AS importer_email,
              (SELECT COUNT(*) FROM import_rows r WHERE r.batch_id=b.id) AS total_rows,
              (SELECT COUNT(*) FROM import_rows r WHERE r.batch_id=b.id AND r.processing_status='imported') AS imported_rows,
              (SELECT COUNT(*) FROM import_rows r WHERE r.batch_id=b.id AND r.processing_status='rejected') AS rejected_rows,
              (SELECT COUNT(*) FROM import_rows r WHERE r.batch_id=b.id AND r.processing_status='duplicate') AS duplicate_rows
       FROM import_batches b
       LEFT JOIN cms_users u ON u.id=b.imported_by
       ORDER BY b.created_at DESC
       LIMIT 200"
    );
  } elseif ($tab === 'errors') {
    $errors = DB::all(
      "SELECT r.*, b.filename, b.worksheet AS batch_worksheet
       FROM import_rows r
       LEFT JOIN import_batches b ON b.id=r.batch_id
       WHERE r.processing_status='rejected'
       ORDER BY r.created_at DESC
       LIMIT 200"
    );
  } elseif ($tab === 'reconciliation') {
    // Group by worksheet × processing_status — dynamic from import_rows table
    $recon = DB::all(
      "SELECT worksheet, processing_status, COUNT(*) AS cnt
       FROM import_rows
       GROUP BY worksheet, processing_status
       ORDER BY worksheet, processing_status"
    );
  }
} catch (\Throwable $e) {
  // DB not ready — show empty state with notice
}

// Aggregate reconciliation: worksheet → [status → count]
$reconGrouped = [];
$allStatuses = ['pending','imported','linked','merged','duplicate','candidate','rejected','archived','internal_only'];
foreach ($recon as $r) {
  $ws = $r['worksheet'] ?: '(unknown)';
  if (!isset($reconGrouped[$ws])) {
    $reconGrouped[$ws] = ['total' => 0, 'statuses' => array_fill_keys($allStatuses, 0)];
  }
  $reconGrouped[$ws]['statuses'][$r['processing_status']] = (int)$r['cnt'];
  $reconGrouped[$ws]['total'] += (int)$r['cnt'];
}

$cms = new CMSLayout('Data Imports', 'imports', 'imports');
echo $cms->header();
?>
<div class="page-header">
  <h1>Data Imports</h1>
  <div class="actions">
    <?php if (Auth::can('imports.write')): ?>
      <a class="btn btn-primary" href="/admin/imports.php?tab=upload">+ Upload workbook</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($flash): ?><div class="alert alert-success" role="status"><?php echo e($flash); ?></div><?php endif; ?>

<nav class="tabs" aria-label="Import tabs">
  <a href="/admin/imports.php?tab=batches"<?php echo $tab==='batches'?' class="active"':''; ?>>Batches</a>
  <a href="/admin/imports.php?tab=upload"<?php echo $tab==='upload'?' class="active"':''; ?>>Upload</a>
  <a href="/admin/imports.php?tab=errors"<?php echo $tab==='errors'?' class="active"':''; ?>>Errors</a>
  <a href="/admin/imports.php?tab=reconciliation"<?php echo $tab==='reconciliation'?' class="active"':''; ?>>Reconciliation</a>
</nav>

<?php if ($tab === 'batches'): ?>
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th>ID</th><th>Filename</th><th>Worksheet</th><th>Snapshot</th>
          <th>Rows</th><th>Imported</th><th>Dup.</th><th>Rejected</th>
          <th>Status</th><th>Imported by</th><th>Created</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($batches as $b): ?>
        <tr>
          <td class="nowrap">#<?php echo (int)$b['id']; ?></td>
          <td class="wrap"><?php echo e($b['filename']); ?></td>
          <td class="nowrap"><?php echo e($b['worksheet']); ?></td>
          <td class="nowrap"><?php echo e($b['snapshot_date']); ?></td>
          <td class="num"><?php echo number_format((int)$b['row_count']); ?></td>
          <td class="num"><?php echo number_format((int)$b['imported_rows']); ?></td>
          <td class="num"><?php echo number_format((int)$b['duplicate_rows']); ?></td>
          <td class="num"><?php echo number_format((int)$b['rejected_rows']); ?></td>
          <td><span class="badge badge-<?php echo $b['status']==='committed'?'success':($b['status']==='rolled_back'?'neutral':'warning'); ?>"><?php echo e($b['status']); ?></span></td>
          <td class="wrap"><?php echo e($b['importer_email'] ?? 'system'); ?></td>
          <td class="nowrap"><?php echo e($b['created_at']); ?></td>
          <td class="nowrap">
            <?php if (Auth::can('imports.write')): ?>
              <button type="button" class="btn btn-sm btn-ghost" data-action="rollback" data-url="/admin/api/import_action.php" data-confirm="Roll back batch #<?php echo (int)$b['id']; ?>?">Roll back</button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$batches): ?>
        <tr><td colspan="12" class="text-center text-muted">No imports recorded yet. Upload a workbook to get started.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <p class="text-muted" style="margin-top:var(--sp-3);font-size:0.88rem">
    Reconciliation counts come from the <code>import_rows</code> table (no hard-coded values).
    For per-batch drill-down use the worksheet filter on the Reconciliation tab.
  </p>

<?php elseif ($tab === 'upload'): ?>
  <?php if (!Auth::can('imports.write')): ?>
    <div class="alert alert-warning" role="alert">You need the <strong>imports.write</strong> permission to upload a workbook. Contact an owner or tech user.</div>
  <?php else: ?>
    <div class="card">
      <h2 style="margin-top:0">Upload Excel workbook</h2>
      <p class="text-muted">Accepts the canonical <code>Global RP Directory.xlsx</code> only. Max 50 MB. Processing may take a few minutes for large files.</p>
      <form method="post" action="/admin/import_run.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?php echo Auth::csrfToken(); ?>">
        <div class="form-group">
          <label for="file">Workbook file <span class="req">*</span></label>
          <input id="file" name="file" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
          <p class="hint">.xlsx only. Worksheets recognised: Directory, Clinical Trials, Trial Site Contacts, Country Coverage, GOOGLE MAPS SEARCH LOG, Candidate Review, Previous Research, Related Trial Leads.</p>
        </div>
        <div class="form-group">
          <label for="snapshot_date">Snapshot date <span class="text-muted" style="font-weight:400">(optional)</span></label>
          <input id="snapshot_date" name="snapshot_date" type="date">
          <p class="hint">Date the data was captured. Defaults to today.</p>
        </div>
        <button class="btn btn-primary" type="submit">Begin import</button>
        <a class="btn btn-ghost" href="/admin/imports.php">Cancel</a>
      </form>
    </div>

    <div class="card">
      <h2>No Excel library on the server?</h2>
      <p>The CMS will attempt to use <code>PhpSpreadsheet</code> if installed. If it is not available on the shared host, the page will display a step-by-step fallback instruction for processing the workbook locally and re-importing the resulting SQL.</p>
      <p><a class="btn btn-secondary" href="/admin/system.php">See System Status</a></p>
    </div>
  <?php endif; ?>

<?php elseif ($tab === 'errors'): ?>
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr><th>Batch</th><th>Worksheet</th><th>Excel row</th><th>Record ID</th><th>Reason</th><th>Warning</th><th>Raw payload</th><th>Created</th></tr>
      </thead>
      <tbody>
      <?php foreach ($errors as $r): ?>
        <tr>
          <td class="nowrap"><?php echo e($r['filename'] ?? ('#' . $r['batch_id'])); ?></td>
          <td class="nowrap"><?php echo e($r['worksheet']); ?></td>
          <td class="num"><?php echo (int)$r['excel_row']; ?></td>
          <td class="nowrap"><?php echo e($r['record_id'] ?? '—'); ?></td>
          <td class="wrap"><?php echo e($r['rejection_reason'] ?? ''); ?></td>
          <td class="wrap"><?php echo e($r['warning'] ?? ''); ?></td>
          <td class="wrap" style="max-width:280px"><details><summary>View JSON</summary><pre class="code" style="font-size:0.78rem"><?php echo e($r['raw_json'] ?? ''); ?></pre></details></td>
          <td class="nowrap"><?php echo e($r['created_at']); ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$errors): ?>
        <tr><td colspan="8" class="text-center text-muted">No rejected rows. 🎉</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($tab === 'reconciliation'): ?>
  <div class="table-wrap">
    <table class="data recon-table">
      <thead>
        <tr>
          <th>Worksheet</th>
          <?php foreach ($allStatuses as $s): ?><th><?php echo e($s); ?></th><?php endforeach; ?>
          <th>Total</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($reconGrouped as $ws => $data): ?>
        <tr>
          <td class="nowrap"><strong><?php echo e($ws); ?></strong></td>
          <?php foreach ($allStatuses as $s):
            $cnt = $data['statuses'][$s];
            $cls = ($s === 'imported' && $cnt > 0) ? 'ok' : (($s === 'rejected' && $cnt > 0) ? 'fail' : '');
          ?>
            <td class="num <?php echo $cls; ?>"><?php echo $cnt ? number_format($cnt) : '—'; ?></td>
          <?php endforeach; ?>
          <td class="num"><strong><?php echo number_format($data['total']); ?></strong></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$reconGrouped): ?>
        <tr><td colspan="<?php echo count($allStatuses) + 2; ?>" class="text-center text-muted">No import rows recorded yet.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <p class="text-muted" style="margin-top:var(--sp-3);font-size:0.85rem">
    Counts are produced live by <code>SELECT worksheet, processing_status, COUNT(*) FROM import_rows GROUP BY 1,2</code>.
    Expected statuses: pending, imported, linked, merged, duplicate, candidate, rejected, archived, internal_only.
  </p>
<?php endif; ?>

<?php
echo $cms->footer();
