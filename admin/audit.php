<?php
/**
 * CMS — Audit log viewer
 *
 * Filters: user_email, action, date range
 * Paginated list with before/after JSON diff.
 *
 * Permission: any signed-in CMS user.
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }

$emailF   = trim($_GET['email'] ?? '');
$actionF = trim($_GET['action'] ?? '');
$from    = preg_replace('/[^0-9-]/', '', $_GET['from'] ?? '');
$to      = preg_replace('/[^0-9-]/', '', $_GET['to'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset  = ($page - 1) * $perPage;

try {
  $where = ['1=1'];
  $params = [];
  if ($emailF !== '') { $where[] = "user_email LIKE ?"; $params[] = '%' . addcslashes($emailF, '%_') . '%'; }
  if ($actionF !== '') { $where[] = "action LIKE ?"; $params[] = '%' . addcslashes($actionF, '%_') . '%'; }
  if ($from) { $where[] = "created_at >= ?"; $params[] = $from . ' 00:00:00'; }
  if ($to)   { $where[] = "created_at <= ?"; $params[] = $to . ' 23:59:59'; }
  $whereSql = implode(' AND ', $where);
  $total = (int)DB::scalar("SELECT COUNT(*) FROM audit_log WHERE $whereSql", $params);
  $rows = DB::all(
    "SELECT id, user_id, user_email, action, record_type, record_id, before_value, after_value, ip, created_at
     FROM audit_log WHERE $whereSql
     ORDER BY created_at DESC, id DESC
     LIMIT $perPage OFFSET $offset",
    $params
  );
} catch (\Throwable $e) { $rows = []; $total = 0; }

// Distinct actions for filter dropdown
$distinctActions = [];
try { $distinctActions = DB::all("SELECT DISTINCT action FROM audit_log ORDER BY action LIMIT 200"); } catch (\Throwable $e) {}

$cms = new CMSLayout('Audit log', 'audit', 'audit');
echo $cms->header();
?>
<div class="page-header"><h1>Audit log</h1></div>

<form method="get" class="toolbar" role="search">
  <div><label for="email" class="sr-only">User email</label>
    <input id="email" name="email" value="<?php echo e($emailF); ?>" placeholder="Filter by user email"></div>
  <div><label for="action" class="sr-only">Action</label>
    <select id="action" name="action">
      <option value="">All actions</option>
      <?php foreach ($distinctActions as $a): ?>
        <option value="<?php echo e($a['action']); ?>"<?php echo $actionF===$a['action']?' selected':''; ?>><?php echo e($a['action']); ?></option>
      <?php endforeach; ?>
    </select></div>
  <div><label for="from" class="sr-only">From date</label><input id="from" name="from" type="date" value="<?php echo e($from); ?>"></div>
  <div><label for="to" class="sr-only">To date</label><input id="to" name="to" type="date" value="<?php echo e($to); ?>"></div>
  <button class="btn btn-primary" type="submit">Filter</button>
  <a class="btn btn-ghost" href="/admin/audit.php">Reset</a>
</form>

<div class="table-wrap">
  <table class="data">
    <thead><tr><th>ID</th><th>When</th><th>User</th><th>Action</th><th>Record</th><th>IP</th><th>Diff</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="num"><?php echo (int)$r['id']; ?></td>
        <td class="nowrap"><?php echo e($r['created_at']); ?></td>
        <td class="wrap"><?php echo e($r['user_email'] ?? ('#' . $r['user_id'])); ?></td>
        <td class="wrap"><strong><?php echo e($r['action']); ?></strong></td>
        <td class="nowrap"><?php echo e($r['record_type'] . ' #' . $r['record_id']); ?></td>
        <td class="nowrap"><?php echo e($r['ip']); ?></td>
        <td class="wrap">
          <?php if ($r['before_value'] || $r['after_value']): ?>
            <details><summary>View diff</summary>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--sp-2);margin-top:var(--sp-2)">
                <div>
                  <h4 style="margin:0 0 var(--sp-1)">Before</h4>
                  <pre class="code" style="font-size:0.78rem;max-height:240px"><?php echo e($r['before_value'] ? prettifyJson($r['before_value']) : '—'); ?></pre>
                </div>
                <div>
                  <h4 style="margin:0 0 var(--sp-1)">After</h4>
                  <pre class="code" style="font-size:0.78rem;max-height:240px"><?php echo e($r['after_value'] ? prettifyJson($r['after_value']) : '—'); ?></pre>
                </div>
              </div>
            </details>
          <?php else: ?>—<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted">No audit entries match these filters.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<nav class="pagination" aria-label="Pagination">
<?php
$pages = max(1, (int)ceil($total / $perPage));
for ($i = 1; $i <= $pages; $i++) {
  $q2 = array_merge($_GET, ['page' => $i]);
  if ($i === $page) echo '<span class="current" aria-current="page">' . $i . '</span>';
  else echo '<a href="/admin/audit.php?' . http_build_query($q2) . '">' . $i . '</a>';
}
?>
</nav>

<p class="text-muted" style="font-size:0.85rem">
  Showing <?php echo number_format(count($rows)); ?> of <?php echo number_format($total); ?> entries.
  Audit records are immutable; deletion only happens if you truncate the table via phpMyAdmin.
</p>
<?php
echo $cms->footer();

// ---------- Helper: pretty-print JSON if possible ----------
function prettifyJson(string $s): string {
  $decoded = json_decode($s, true);
  return $decoded === null ? $s : json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
