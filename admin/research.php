<?php
/**
 * CMS — Research dashboard
 *
 * Tabs:
 *   coverage   — country_coverage table (searchable list)
 *   maps       — maps_search_log table
 *   candidates — candidate_review with status workflow buttons
 *   previous   — previous_research with optional linked_entry_id
 *
 * Permission: analytics.read (any signed-in CMS user)
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('analytics.read');

$tab = $_GET['tab'] ?? 'coverage';
if (!in_array($tab, ['coverage','maps','candidates','previous'], true)) $tab = 'coverage';

$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;
$flash = $_GET['flash'] ?? '';

$rows = []; $total = 0;
try {
  $like = '%' . addcslashes($q, '%_') . '%';
  if ($tab === 'coverage') {
    $where = $q ? "(country LIKE ? OR region LIKE ? OR iso_code LIKE ? OR subregion LIKE ?)" : '1=1';
    $params = $q ? [$like, $like, $like, $like] : [];
    $total = (int)DB::scalar("SELECT COUNT(*) FROM country_coverage WHERE $where", $params);
    $rows = DB::all(
      "SELECT region, country, iso_code, subregion, baseline_contacts, expansion_records,
              total_directory_contacts, rp_study_site_records, cities_searched, maps_queries,
              relevant_candidates, officially_verified, maps_only_retained, rejected_queued,
              coverage_note, research_completed
       FROM country_coverage WHERE $where
       ORDER BY region, country
       LIMIT $perPage OFFSET $offset", $params
    );
  } elseif ($tab === 'maps') {
    $where = $q ? "(country LIKE ? OR city LIKE ? OR search_phrase LIKE ? OR category_searched LIKE ?)" : '1=1';
    $params = $q ? [$like, $like, $like, $like] : [];
    $total = (int)DB::scalar("SELECT COUNT(*) FROM maps_search_log WHERE $where", $params);
    $rows = DB::all(
      "SELECT region, country, state_province, city, language, search_phrase, category_searched,
              search_date, profiles_reviewed, relevant_candidates, new_records, duplicates,
              rejected_candidates, saturation_status, notes
       FROM maps_search_log WHERE $where
       ORDER BY search_date DESC, country, city
       LIMIT $perPage OFFSET $offset", $params
    );
  } elseif ($tab === 'candidates') {
    $statusFilter = $_GET['cand_status'] ?? 'unresolved';
    if (!in_array($statusFilter, ['unresolved','investigating','approved','added','rejected','archived'], true)) $statusFilter = 'unresolved';
    $where = $q ? "(country LIKE ? OR city LIKE ? OR candidate_organization LIKE ? OR category LIKE ?)" : '1=1';
    $params = $q ? [$like, $like, $like, $like] : [];
    if ($statusFilter) { $where .= " AND current_status=?"; $params[] = $statusFilter; }
    $total = (int)DB::scalar("SELECT COUNT(*) FROM candidate_review WHERE $where", $params);
    $rows = DB::all(
      "SELECT id, country, state_province, city, candidate_organization, category, provider_type,
              public_phone, website, maps_url, current_status, reason_next_step, checked_date,
              source_research_file, notes
       FROM candidate_review WHERE $where
       ORDER BY created_at DESC
       LIMIT $perPage OFFSET $offset", $params
    );
    $candCounts = [];
    foreach (DB::all("SELECT current_status, COUNT(*) AS c FROM candidate_review GROUP BY current_status") as $r) $candCounts[$r['current_status']] = (int)$r['c'];
  } elseif ($tab === 'previous') {
    $where = $q ? "(country LIKE ? OR organization LIKE ? OR location LIKE ? OR category LIKE ?)" : '1=1';
    $params = $q ? [$like, $like, $like, $like] : [];
    $total = (int)DB::scalar("SELECT COUNT(*) FROM previous_research WHERE $where", $params);
    $rows = DB::all(
      "SELECT id, prior_id, country, organization, category, location, rp_focus_services,
              public_email, phone_contact, website, evidence_date, linked_entry_id, notes
       FROM previous_research WHERE $where
       ORDER BY evidence_date DESC, country, organization
       LIMIT $perPage OFFSET $offset", $params
    );
  }
} catch (\Throwable $e) { $rows = []; $total = 0; $candCounts = []; }

$cms = new CMSLayout('Research', 'research', 'research');
echo $cms->header();
?>
<div class="page-header"><h1>Research dashboard</h1></div>

<?php if ($flash): ?><div class="alert alert-success" role="status"><?php echo e($flash); ?></div><?php endif; ?>

<nav class="tabs" aria-label="Research tabs">
  <a href="/admin/research.php?tab=coverage"<?php echo $tab==='coverage'?' class="active"':''; ?>>Country coverage</a>
  <a href="/admin/research.php?tab=maps"<?php echo $tab==='maps'?' class="active"':''; ?>>Maps search log</a>
  <a href="/admin/research.php?tab=candidates"<?php echo $tab==='candidates'?' class="active"':''; ?>>Candidate review</a>
  <a href="/admin/research.php?tab=previous"<?php echo $tab==='previous'?' class="active"':''; ?>>Previous research</a>
</nav>

<form method="get" class="toolbar" role="search">
  <input type="hidden" name="tab" value="<?php echo e($tab); ?>">
  <?php if ($tab === 'candidates' && isset($candCounts)): ?>
    <input type="hidden" name="cand_status" value="<?php echo e($_GET['cand_status'] ?? 'unresolved'); ?>">
  <?php endif; ?>
  <div class="search"><label for="q" class="sr-only">Search</label><input id="q" name="q" value="<?php echo e($q); ?>" placeholder="Search research…"></div>
  <button class="btn btn-primary" type="submit">Filter</button>
  <a class="btn btn-ghost" href="/admin/research.php?tab=<?php echo e($tab); ?>">Reset</a>
</form>

<?php if ($tab === 'candidates' && isset($candCounts)): ?>
  <div style="display:flex;gap:var(--sp-2);flex-wrap:wrap;margin-bottom:var(--sp-3)">
    <?php foreach (['unresolved','investigating','approved','added','rejected','archived'] as $s): ?>
      <a class="btn btn-sm <?php echo ($_GET['cand_status'] ?? 'unresolved')===$s?'btn-primary':'btn-secondary'; ?>" href="/admin/research.php?tab=candidates&cand_status=<?php echo $s; ?>"><?php echo ucfirst($s); ?> (<?php echo number_format($candCounts[$s] ?? 0); ?>)</a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="table-wrap">
  <table class="data">
    <?php if ($tab === 'coverage'): ?>
      <thead><tr>
        <th>Region</th><th>Country</th><th>ISO</th><th>Baseline</th><th>Expansion</th>
        <th>Total contacts</th><th>RP study sites</th><th>Cities</th><th>Maps queries</th>
        <th>Relevant candidates</th><th>Verified</th><th>Research completed</th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="nowrap"><?php echo e($r['region']); ?></td>
          <td class="nowrap"><strong><?php echo e($r['country']); ?></strong></td>
          <td class="nowrap"><?php echo e($r['iso_code']); ?></td>
          <td class="num"><?php echo number_format((int)$r['baseline_contacts']); ?></td>
          <td class="num"><?php echo number_format((int)$r['expansion_records']); ?></td>
          <td class="num"><?php echo number_format((int)$r['total_directory_contacts']); ?></td>
          <td class="num"><?php echo number_format((int)$r['rp_study_site_records']); ?></td>
          <td class="num"><?php echo number_format((int)$r['cities_searched']); ?></td>
          <td class="num"><?php echo number_format((int)$r['maps_queries']); ?></td>
          <td class="num"><?php echo number_format((int)$r['relevant_candidates']); ?></td>
          <td class="num"><?php echo number_format((int)$r['officially_verified']); ?></td>
          <td class="nowrap"><?php echo e($r['research_completed']); ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="12" class="text-center text-muted">No coverage data.</td></tr><?php endif; ?>
      </tbody>
    <?php elseif ($tab === 'maps'): ?>
      <thead><tr>
        <th>Date</th><th>Country</th><th>City</th><th>Language</th><th>Search phrase</th>
        <th>Category</th><th>Reviewed</th><th>Relevant</th><th>New</th><th>Dup.</th><th>Rejected</th><th>Saturation</th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="nowrap"><?php echo e($r['search_date']); ?></td>
          <td class="nowrap"><?php echo e($r['country']); ?></td>
          <td class="nowrap"><?php echo e($r['city']); ?></td>
          <td class="nowrap"><?php echo e($r['language']); ?></td>
          <td class="wrap"><?php echo e($r['search_phrase']); ?></td>
          <td class="nowrap"><?php echo e($r['category_searched']); ?></td>
          <td class="num"><?php echo number_format((int)$r['profiles_reviewed']); ?></td>
          <td class="num"><?php echo number_format((int)$r['relevant_candidates']); ?></td>
          <td class="num"><?php echo number_format((int)$r['new_records']); ?></td>
          <td class="num"><?php echo number_format((int)$r['duplicates']); ?></td>
          <td class="num"><?php echo number_format((int)$r['rejected_candidates']); ?></td>
          <td class="nowrap"><?php echo e($r['saturation_status']); ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="12" class="text-center text-muted">No maps search log entries.</td></tr><?php endif; ?>
      </tbody>
    <?php elseif ($tab === 'candidates'): ?>
      <thead><tr>
        <th>Country</th><th>City</th><th>Organisation</th><th>Category</th><th>Phone</th>
        <th>Website</th><th>Status</th><th>Next step</th><th>Checked</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr id="cand-<?php echo (int)$r['id']; ?>">
          <td class="nowrap"><?php echo e($r['country']); ?></td>
          <td class="nowrap"><?php echo e($r['city']); ?></td>
          <td class="wrap"><?php echo e($r['candidate_organization']); ?></td>
          <td class="nowrap"><?php echo e($r['category']); ?></td>
          <td class="nowrap"><?php echo e($r['public_phone']); ?></td>
          <td class="wrap"><?php if ($r['website']): ?><a href="<?php echo e($r['website']); ?>" target="_blank" rel="noopener">link</a><?php endif; ?></td>
          <td class="nowrap"><span class="badge badge-<?php echo $r['current_status']==='approved'?'success':($r['current_status']==='rejected'?'error':'warning'); ?>"><?php echo e($r['current_status']); ?></span></td>
          <td class="wrap"><?php echo e($r['reason_next_step']); ?></td>
          <td class="nowrap"><?php echo e($r['checked_date']); ?></td>
          <td class="nowrap">
            <select aria-label="Change status" onchange="window.candSetStatus && window.candSetStatus(<?php echo (int)$r['id']; ?>, this.value)">
              <?php foreach (['unresolved','investigating','approved','added','rejected','archived'] as $s): ?>
                <option value="<?php echo $s; ?>"<?php echo $r['current_status']===$s?' selected':''; ?>><?php echo ucfirst($s); ?></option>
              <?php endforeach; ?>
            </select>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="10" class="text-center text-muted">No candidates in this state.</td></tr><?php endif; ?>
      </tbody>
    <?php elseif ($tab === 'previous'): ?>
      <thead><tr>
        <th>Prior ID</th><th>Country</th><th>Organisation</th><th>Category</th><th>Location</th>
        <th>Email</th><th>Phone</th><th>Website</th><th>Evidence date</th><th>Linked entry</th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="nowrap"><?php echo e($r['prior_id']); ?></td>
          <td class="nowrap"><?php echo e($r['country']); ?></td>
          <td class="wrap"><?php echo e($r['organization']); ?></td>
          <td class="nowrap"><?php echo e($r['category']); ?></td>
          <td class="wrap"><?php echo e($r['location']); ?></td>
          <td class="wrap"><?php echo e($r['public_email']); ?></td>
          <td class="nowrap"><?php echo e($r['phone_contact']); ?></td>
          <td class="wrap"><?php if ($r['website']): ?><a href="<?php echo e($r['website']); ?>" target="_blank" rel="noopener">link</a><?php endif; ?></td>
          <td class="nowrap"><?php echo e($r['evidence_date']); ?></td>
          <td class="nowrap"><?php if ($r['linked_entry_id']): ?><a href="/admin/directory_edit.php?id=<?php echo (int)$r['linked_entry_id']; ?>">#<?php echo (int)$r['linked_entry_id']; ?></a><?php else: ?>—<?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="10" class="text-center text-muted">No previous research records.</td></tr><?php endif; ?>
      </tbody>
    <?php endif; ?>
  </table>
</div>

<nav class="pagination" aria-label="Pagination">
<?php
$pages = max(1, (int)ceil($total / $perPage));
for ($i = 1; $i <= $pages; $i++) {
  $q2 = array_merge($_GET, ['tab' => $tab, 'page' => $i]);
  if ($i === $page) echo '<span class="current" aria-current="page">' . $i . '</span>';
  else echo '<a href="/admin/research.php?' . http_build_query($q2) . '">' . $i . '</a>';
}
?>
</nav>

<?php if ($tab === 'candidates'): ?>
<script>
window.candSetStatus = function(id, status) {
  var fd = new FormData();
  fd.append('csrf', window.CSRF_TOKEN);
  fd.append('candidate_id', id);
  fd.append('status', status);
  fetch('/admin/api/candidate_action.php', { method: 'POST', body: fd, headers: { 'X-CSRF-Token': window.CSRF_TOKEN } })
    .then(function(r){ return r.json(); })
    .then(function(d){ if (d.ok) window.flashMsg('Updated to ' + status, 'success'); else window.alert(d.message || 'Failed'); })
    .catch(function(){ window.alert('Network error'); });
};
</script>
<?php endif; ?>

<?php
echo $cms->footer();
