<?php
/**
 * CMS — Clinical Trials list + Leads tab
 *
 * GET /admin/trials.php             — trials list (search + status filter + pagination)
 * GET /admin/trials.php?tab=leads   — related_trial_leads review workflow
 *
 * Permission: trials.read
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('trials.read');

$tab = $_GET['tab'] ?? 'trials';
if (!in_array($tab, ['trials','leads'], true)) $tab = 'trials';

$q      = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

// ---------- Leads tab — handle AJAX status update via data-action ----------
// The data-action buttons POST to /admin/api/admin_action.php which we don't have.
// For MVP, we provide a small inline POST handler here for the lead review buttons.
$flash = $_GET['flash'] ?? '';

try {
  if ($tab === 'trials') {
    $where = ["1=1"];
    $params = [];
    if ($q !== '') {
      $like = '%' . addcslashes($q, '%_') . '%';
      $where[] = "(MATCH(study_title, conditions, interventions, lead_sponsor) AGAINST (? IN NATURAL LANGUAGE MODE) OR nct_id LIKE ? OR lead_sponsor LIKE ?)";
      array_push($params, $q, $like, $like);
    }
    if ($status !== '') { $where[] = "overall_status = ?"; $params[] = $status; }
    $whereSql = implode(' AND ', $where);
    $total = (int)DB::scalar("SELECT COUNT(*) FROM clinical_trials WHERE $whereSql", $params);
    $trials = DB::all(
      "SELECT nct_id, overall_status, study_title, study_type, phase, lead_sponsor, conditions, publication_status, view_count, checked_date
       FROM clinical_trials WHERE $whereSql
       ORDER BY CASE WHEN overall_status='RECRUITING' THEN 0 ELSE 1 END, nct_id ASC
       LIMIT $perPage OFFSET $offset",
      $params
    );
    $statuses = DB::all("SELECT DISTINCT overall_status FROM clinical_trials WHERE overall_status<>'' ORDER BY overall_status");
  } else {
    // Leads
    $leadFilter = $_GET['lead_status'] ?? 'unreviewed';
    if (!in_array($leadFilter, ['unreviewed','relevant','not_relevant','archived'], true)) $leadFilter = 'unreviewed';
    $leads = DB::all(
      "SELECT * FROM related_trial_leads WHERE review_status=? ORDER BY created_at DESC LIMIT 200",
      [$leadFilter]
    );
    $leadCounts = [];
    foreach (DB::all("SELECT review_status, COUNT(*) AS c FROM related_trial_leads GROUP BY review_status") as $r) {
      $leadCounts[$r['review_status']] = (int)$r['c'];
    }
  }
} catch (\Throwable $e) {
  $trials = []; $leads = []; $statuses = []; $leadCounts = []; $total = 0;
}

$cms = new CMSLayout('Clinical Trials', 'trials', 'trials');
echo $cms->header();
?>
<div class="page-header">
  <h1>Clinical Trials</h1>
  <div class="actions"><a class="btn btn-secondary" href="/discover/trials/" target="_blank" rel="noopener">View public trials →</a></div>
</div>

<?php if ($flash): ?><div class="alert alert-success" role="status"><?php echo e($flash); ?></div><?php endif; ?>

<nav class="tabs" aria-label="Trials tabs">
  <a href="/admin/trials.php?tab=trials"<?php echo $tab==='trials'?' class="active"':''; ?>>Trials (<?php echo number_format($total ?? 0); ?>)</a>
  <a href="/admin/trials.php?tab=leads"<?php echo $tab==='leads'?' class="active"':''; ?>>Related trial leads</a>
</nav>

<?php if ($tab === 'trials'): ?>
  <form method="get" class="toolbar" role="search">
    <input type="hidden" name="tab" value="trials">
    <div class="search"><label for="q" class="sr-only">Search trials</label>
      <input id="q" name="q" value="<?php echo e($q); ?>" placeholder="Search title, sponsor, NCT ID, conditions…"></div>
    <div><label for="status" class="sr-only">Status</label>
      <select id="status" name="status"><option value="">All statuses</option>
        <?php foreach ($statuses as $s): ?><option value="<?php echo e($s['overall_status']); ?>"<?php echo $status===$s['overall_status']?' selected':''; ?>><?php echo e($s['overall_status']); ?></option><?php endforeach; ?>
      </select></div>
    <button class="btn btn-primary" type="submit">Filter</button>
    <a class="btn btn-ghost" href="/admin/trials.php?tab=trials">Reset</a>
  </form>

  <div class="table-wrap">
    <table class="data">
      <thead><tr>
        <th>NCT ID</th><th>Title</th><th>Phase</th><th>Sponsor</th><th>Conditions</th>
        <th>Status</th><th>Pub.</th><th>Views</th><th>Checked</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php foreach ($trials as $t): ?>
        <tr>
          <td class="nowrap"><a href="/admin/trial_edit.php?nct=<?php echo e($t['nct_id']); ?>"><?php echo e($t['nct_id']); ?></a></td>
          <td class="wrap"><?php echo e(mb_strlen($t['study_title']) > 100 ? mb_substr($t['study_title'],0,100).'…' : $t['study_title']); ?></td>
          <td class="nowrap"><?php echo e($t['phase']); ?></td>
          <td class="wrap"><?php echo e($t['lead_sponsor']); ?></td>
          <td class="wrap"><?php echo e(mb_strlen($t['conditions']) > 80 ? mb_substr($t['conditions'],0,80).'…' : $t['conditions']); ?></td>
          <td class="nowrap"><span class="badge badge-<?php echo $t['overall_status']==='RECRUITING'?'success':($t['overall_status']==='COMPLETED'?'neutral':'info'); ?>"><?php echo e($t['overall_status']); ?></span></td>
          <td class="nowrap"><span class="badge badge-<?php echo $t['publication_status']==='published'?'success':'warning'; ?>"><?php echo e($t['publication_status']); ?></span></td>
          <td class="num"><?php echo number_format((int)$t['view_count']); ?></td>
          <td class="nowrap"><?php echo e($t['checked_date']); ?></td>
          <td class="nowrap"><a class="btn btn-sm btn-secondary" href="/admin/trial_edit.php?nct=<?php echo e($t['nct_id']); ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$trials): ?><tr><td colspan="10" class="text-center text-muted">No trials match.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <nav class="pagination" aria-label="Pagination">
  <?php
  $pages = max(1, (int)ceil($total / $perPage));
  for ($i = 1; $i <= $pages; $i++) {
    $q2 = array_merge($_GET, ['tab' => 'trials', 'page' => $i]);
    if ($i === $page) echo '<span class="current" aria-current="page">' . $i . '</span>';
    else echo '<a href="/admin/trials.php?' . http_build_query($q2) . '">' . $i . '</a>';
  }
  ?>
  </nav>

<?php else: // leads tab ?>
  <p class="text-muted">Review trial leads surfaced from external data sources. Mark each lead as <strong>relevant</strong>, <strong>not relevant</strong>, or <strong>archive</strong> to clear the queue.</p>

  <div style="display:flex;gap:var(--sp-2);flex-wrap:wrap;margin-bottom:var(--sp-3)">
    <?php foreach (['unreviewed'=>'Unreviewed','relevant'=>'Relevant','not_relevant'=>'Not relevant','archived'=>'Archived'] as $k=>$label): ?>
      <a class="btn btn-sm <?php echo ($_GET['lead_status'] ?? 'unreviewed')===$k?'btn-primary':'btn-secondary'; ?>" href="/admin/trials.php?tab=leads&lead_status=<?php echo $k; ?>"><?php echo e($label); ?> (<?php echo number_format($leadCounts[$k] ?? 0); ?>)</a>
    <?php endforeach; ?>
  </div>

  <div class="table-wrap">
    <table class="data">
      <thead><tr>
        <th>NCT ID</th><th>Study title</th><th>Conditions</th><th>Review reason</th>
        <th>Status</th><th>Created</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php foreach ($leads as $l): ?>
        <tr id="lead-<?php echo (int)$l['id']; ?>">
          <td class="nowrap"><?php echo e($l['nct_id']); ?></td>
          <td class="wrap"><?php echo e($l['study_title']); ?></td>
          <td class="wrap"><?php echo e($l['conditions']); ?></td>
          <td class="wrap"><?php echo e($l['review_reason']); ?></td>
          <td class="nowrap"><span class="badge badge-<?php echo $l['review_status']==='relevant'?'success':($l['review_status']==='not_relevant'?'error':'neutral'); ?>"><?php echo e($l['review_status']); ?></span></td>
          <td class="nowrap"><?php echo e($l['created_at']); ?></td>
          <td class="nowrap">
            <?php if (Auth::can('trials.edit')): ?>
              <button class="btn btn-sm btn-secondary" data-action="lead_review"
                      data-url="/admin/api/lead_action.php"
                      data-hide="lead-<?php echo (int)$l['id']; ?>"
                      data-lead-id="<?php echo (int)$l['id']; ?>" data-status="relevant">Relevant</button>
              <button class="btn btn-sm btn-ghost" data-action="lead_review"
                      data-url="/admin/api/lead_action.php"
                      data-hide="lead-<?php echo (int)$l['id']; ?>"
                      data-lead-id="<?php echo (int)$l['id']; ?>" data-status="not_relevant">Not relevant</button>
              <button class="btn btn-sm btn-ghost" data-action="lead_review"
                      data-url="/admin/api/lead_action.php"
                      data-hide="lead-<?php echo (int)$l['id']; ?>"
                      data-lead-id="<?php echo (int)$l['id']; ?>" data-status="archived">Archive</button>
            <?php else: ?>
              <span class="text-muted">Read-only</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$leads): ?><tr><td colspan="7" class="text-center text-muted">No leads in this state.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if (Auth::can('trials.edit')): ?>
    <p class="text-muted" style="font-size:0.85rem">
      The buttons above POST to <code>/admin/api/lead_action.php</code> via the shared <code>data-action</code> JS handler.
      The endpoint is provided as part of the API surface — see <code>admin/api/lead_action.php</code> if you wish to add server-side validation logic.
    </p>
  <?php endif; ?>
<?php endif; ?>

<?php
echo $cms->footer();
