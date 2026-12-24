<?php
/**
 * CMS — Support requests
 *
 * GET  /admin/support.php                  — list (status filter)
 * GET  /admin/support.php?view=N           — view detail
 * POST                                       — change status / delete + audit
 *
 * Permission: support.read
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('support.read');

$userId = (int)(Auth::user()['id'] ?? 0);
$statusFilter = $_GET['status'] ?? '';
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$flash = $_GET['flash'] ?? '';

$validStatuses = ['new','in_progress','resolved','closed'];

// ---------- POST handler ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  Auth::requireCsrf();
  $id = (int)($_POST['id'] ?? 0);
  $action = $_POST['action'] ?? '';
  if ($id > 0 && Auth::can('support.update')) {
    try {
      $before = json_encode(DB::one("SELECT * FROM support_requests WHERE id=?", [$id]), JSON_UNESCAPED_UNICODE);
      if ($action === 'delete') {
        DB::pdo()->prepare("DELETE FROM support_requests WHERE id=?")->execute([$id]);
        Auth::audit($userId, 'support_delete', 'support_requests', (string)$id, $before);
        redirect('/admin/support.php?flash=' . urlencode('Request deleted.') . ($statusFilter ? '&status=' . urlencode($statusFilter) : ''));
      } elseif (in_array($action, $validStatuses, true)) {
        DB::pdo()->prepare("UPDATE support_requests SET status=? WHERE id=?")->execute([$action, $id]);
        Auth::audit($userId, 'support_status', 'support_requests', (string)$id, $before, json_encode(['status' => $action]));
        redirect('/admin/support.php?view=' . $id . '&flash=' . urlencode('Status updated to ' . $action . '.'));
      }
    } catch (\Throwable $e) {
      redirect('/admin/support.php?flash=' . urlencode('Action failed: ' . $e->getMessage()));
    }
  }
}

// ---------- List ----------
try {
  $where = $statusFilter && in_array($statusFilter, $validStatuses, true) ? "status=? " : "1=1 ";
  $params = $statusFilter && in_array($statusFilter, $validStatuses, true) ? [$statusFilter] : [];
  $rows = DB::all(
    "SELECT id, name, email, subject, status, created_at FROM support_requests WHERE $where ORDER BY created_at DESC LIMIT 200",
    $params
  );
  $counts = [];
  foreach (DB::all("SELECT status, COUNT(*) AS c FROM support_requests GROUP BY status") as $r) $counts[$r['status']] = (int)$r['c'];
} catch (\Throwable $e) { $rows = []; $counts = []; }

// ---------- Detail view ----------
$detail = null;
if ($viewId > 0) {
  $detail = DB::one("SELECT * FROM support_requests WHERE id=?", [$viewId]);
}

$cms = new CMSLayout('Support', 'support', 'support');
echo $cms->header();
?>
<div class="page-header"><h1>Support requests</h1></div>

<?php if ($flash): ?><div class="alert alert-success" role="status"><?php echo e($flash); ?></div><?php endif; ?>

<div style="display:flex;gap:var(--sp-2);flex-wrap:wrap;margin-bottom:var(--sp-3)">
  <a class="btn btn-sm <?php echo $statusFilter===''?'btn-primary':'btn-secondary'; ?>" href="/admin/support.php">All</a>
  <?php foreach ($validStatuses as $s): ?>
    <a class="btn btn-sm <?php echo $statusFilter===$s?'btn-primary':'btn-secondary'; ?>" href="/admin/support.php?status=<?php echo $s; ?>"><?php echo ucfirst(str_replace('_',' ',$s)); ?> (<?php echo number_format($counts[$s] ?? 0); ?>)</a>
  <?php endforeach; ?>
</div>

<?php if ($detail): ?>
  <div class="card">
    <h2 style="margin-top:0"><?php echo e($detail['subject']); ?></h2>
    <p class="text-muted" style="font-size:0.88rem;margin-top:0">
      From <?php echo e($detail['name']); ?> &lt;<?php echo e($detail['email']); ?>&gt;
      · <?php echo e($detail['created_at']); ?>
      · <span class="badge badge-<?php echo $detail['status']==='resolved'?'success':($detail['status']==='closed'?'neutral':'warning'); ?>"><?php echo e($detail['status']); ?></span>
    </p>
    <hr>
    <div style="white-space:pre-wrap;font-family:inherit"><?php echo e($detail['message']); ?></div>
    <hr>
    <p style="margin-top:var(--sp-4);display:flex;gap:var(--sp-2);flex-wrap:wrap">
      <a class="btn btn-secondary" href="mailto:<?php echo e($detail['email']); ?>?subject=Re: <?php echo rawurlencode($detail['subject']); ?>">Reply by email →</a>
      <?php if (Auth::can('support.update')): ?>
        <form method="post" style="display:inline-flex;gap:var(--sp-2);flex-wrap:wrap">
          <input type="hidden" name="csrf" value="<?php echo Auth::csrfToken(); ?>">
          <input type="hidden" name="id" value="<?php echo (int)$detail['id']; ?>">
          <label for="action" style="font-size:0.88rem;font-weight:600;align-self:center">Change status:</label>
          <select id="action" name="action" onchange="this.form.submit()">
            <option value="">— choose —</option>
            <?php foreach ($validStatuses as $s): ?>
              <option value="<?php echo $s; ?>"<?php echo $detail['status']===$s?' selected':''; ?>><?php echo ucfirst(str_replace('_',' ',$s)); ?></option>
            <?php endforeach; ?>
            <option value="delete">Delete</option>
          </select>
          <button class="btn btn-sm btn-primary" type="submit" onclick="var v=document.getElementById('action').value; if(v==='delete'){return confirm('Delete this request permanently?');} return true;">Apply</button>
        </form>
      <?php endif; ?>
    </p>
  </div>
  <p><a class="btn btn-ghost" href="/admin/support.php<?php echo $statusFilter ? '?status=' . urlencode($statusFilter) : ''; ?>">← Back to list</a></p>
<?php endif; ?>

<h2>All requests</h2>
<div class="table-wrap">
  <table class="data">
    <thead><tr><th>ID</th><th>From</th><th>Subject</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="num">#<?php echo (int)$r['id']; ?></td>
        <td class="wrap"><?php echo e($r['name']); ?><br><span class="text-muted" style="font-size:0.8rem"><?php echo e($r['email']); ?></span></td>
        <td class="wrap"><a href="/admin/support.php?view=<?php echo (int)$r['id']; ?>"><?php echo e($r['subject']); ?></a></td>
        <td class="nowrap"><span class="badge badge-<?php echo $r['status']==='resolved'?'success':($r['status']==='closed'?'neutral':'warning'); ?>"><?php echo e($r['status']); ?></span></td>
        <td class="nowrap"><?php echo e($r['created_at']); ?></td>
        <td class="nowrap"><a class="btn btn-sm btn-secondary" href="/admin/support.php?view=<?php echo (int)$r['id']; ?>">Open</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted">No requests in this state.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php
echo $cms->footer();
