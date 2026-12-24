<?php
/**
 * CMS — Analytics dashboard
 *
 * Tabs:
 *   overview         — KPIs + small bar charts for the selected date range
 *   zero             — search_analytics WHERE result_count=0 grouped by query
 *   popular_resources — directory_entries ORDER BY view_count DESC LIMIT 20
 *   popular_searches — search_analytics GROUP BY query
 *
 * Permission: analytics.read
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('analytics.read');

$tab = $_GET['tab'] ?? 'overview';
if (!in_array($tab, ['overview','zero','popular_resources','popular_searches'], true)) $tab = 'overview';

// ---------- Date range ----------
$range = $_GET['range'] ?? '30';
$ranges = ['today' => '1 day', '7' => '7 day', '30' => '30 day', '90' => '90 day'];
if (isset($_GET['from']) && isset($_GET['to'])) {
  $from = preg_replace('/[^0-9-]/', '', $_GET['from']);
  $to   = preg_replace('/[^0-9-]/', '', $_GET['to']);
  if ($from && $to) $range = 'custom';
}
if (!isset($ranges[$range]) && $range !== 'custom') $range = '30';

switch ($range) {
  case 'today': $interval = '1 DAY'; break;
  case '7':  $interval = '7 DAY'; break;
  case '30': $interval = '30 DAY'; break;
  case '90': $interval = '90 DAY'; break;
  case 'custom':
    $interval = null;
    break;
  default: $interval = '30 DAY';
}
$whereSql = $range === 'custom'
  ? "created_at >= " . DB::pdo()->quote($from . ' 00:00:00') . " AND created_at <= " . DB::pdo()->quote($to . ' 23:59:59')
  : "created_at >= DATE_SUB(NOW(), INTERVAL $interval)";

try {
  $pageViews = (int)DB::scalar("SELECT COUNT(*) FROM analytics_events WHERE event_type='page_view' AND $whereSql");
  $dirSearches = (int)DB::scalar("SELECT COUNT(*) FROM search_analytics WHERE $whereSql");
  $zeroSearches = (int)DB::scalar("SELECT COUNT(*) FROM search_analytics WHERE result_count=0 AND $whereSql");
  $resourceViews = (int)DB::scalar("SELECT COUNT(*) FROM analytics_events WHERE event_type='resource_view' AND $whereSql");
  $trialViews = (int)DB::scalar("SELECT COUNT(*) FROM analytics_events WHERE event_type='trial_view' AND $whereSql");
  $outboundClicks = (int)DB::scalar("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('website_click','phone_click','email_click','whatsapp_click','maps_click') AND $whereSql");
  $savedResources = (int)DB::scalar("SELECT COUNT(*) FROM saved_resources WHERE $whereSql");
  $newPublicUsers = (int)DB::scalar("SELECT COUNT(*) FROM public_users WHERE $whereSql");

  $byType = DB::all("SELECT event_type, COUNT(*) AS c FROM analytics_events WHERE $whereSql GROUP BY event_type ORDER BY c DESC LIMIT 20");
  $maxType = 1;
  foreach ($byType as $r) $maxType = max($maxType, (int)$r['c']);
} catch (\Throwable $e) {
  $pageViews = $dirSearches = $zeroSearches = $resourceViews = $trialViews = $outboundClicks = $savedResources = $newPublicUsers = 0;
  $byType = [];
  $maxType = 1;
}

// ---------- Tab data ----------
try {
  if ($tab === 'zero') {
    $rows = DB::all("SELECT query, COUNT(*) AS c, MAX(created_at) AS last_seen FROM search_analytics WHERE result_count=0 AND $whereSql GROUP BY query ORDER BY c DESC LIMIT 100");
  } elseif ($tab === 'popular_resources') {
    $rows = DB::all("SELECT id, record_id, organization_name, city, country, view_count, is_featured FROM directory_entries WHERE publication_status='published' ORDER BY view_count DESC LIMIT 20");
  } elseif ($tab === 'popular_searches') {
    $rows = DB::all("SELECT query, COUNT(*) AS c, SUM(result_count) AS total_results, MAX(created_at) AS last_seen FROM search_analytics WHERE $whereSql GROUP BY query ORDER BY c DESC LIMIT 100");
  } else {
    $rows = [];
  }
} catch (\Throwable $e) { $rows = []; }

$cms = new CMSLayout('Analytics', 'analytics', 'analytics');
echo $cms->header();
?>
<div class="page-header"><h1>Analytics</h1></div>

<nav class="tabs" aria-label="Analytics tabs">
  <a href="/admin/analytics.php?tab=overview"<?php echo $tab==='overview'?' class="active"':''; ?>>Overview</a>
  <a href="/admin/analytics.php?tab=zero"<?php echo $tab==='zero'?' class="active"':''; ?>>Zero results</a>
  <a href="/admin/analytics.php?tab=popular_resources"<?php echo $tab==='popular_resources'?' class="active"':''; ?>>Popular resources</a>
  <a href="/admin/analytics.php?tab=popular_searches"<?php echo $tab==='popular_searches'?' class="active"':''; ?>>Popular searches</a>
</nav>

<form method="get" class="toolbar" role="search" style="margin-bottom:var(--sp-4)">
  <input type="hidden" name="tab" value="<?php echo e($tab); ?>">
  <div><label for="range" class="sr-only">Date range</label>
    <select id="range" name="range" onchange="this.form.submit()">
      <option value="today"<?php echo $range==='today'?' selected':''; ?>>Today</option>
      <option value="7"<?php echo $range==='7'?' selected':''; ?>>Last 7 days</option>
      <option value="30"<?php echo $range==='30'?' selected':''; ?>>Last 30 days</option>
      <option value="90"<?php echo $range==='90'?' selected':''; ?>>Last 90 days</option>
      <option value="custom"<?php echo $range==='custom'?' selected':''; ?>>Custom range</option>
    </select>
  </div>
  <?php if ($range === 'custom'): ?>
    <div><label for="from" class="sr-only">From</label><input id="from" name="from" type="date" value="<?php echo e($from ?? ''); ?>"></div>
    <div><label for="to" class="sr-only">To</label><input id="to" name="to" type="date" value="<?php echo e($to ?? ''); ?>"></div>
    <button class="btn btn-primary" type="submit">Apply</button>
  <?php endif; ?>
</form>

<?php if ($tab === 'overview'): ?>
  <div class="kpi-grid">
    <div class="kpi"><div class="v"><?php echo number_format($pageViews); ?></div><div class="l">Page views</div></div>
    <div class="kpi"><div class="v"><?php echo number_format($dirSearches); ?></div><div class="l">Directory searches</div></div>
    <div class="kpi"><div class="v"><?php echo number_format($zeroSearches); ?></div><div class="l">Zero-result searches</div></div>
    <div class="kpi"><div class="v"><?php echo number_format($resourceViews); ?></div><div class="l">Resource views</div></div>
    <div class="kpi"><div class="v"><?php echo number_format($trialViews); ?></div><div class="l">Trial views</div></div>
    <div class="kpi"><div class="v"><?php echo number_format($outboundClicks); ?></div><div class="l">Outbound clicks</div></div>
    <div class="kpi"><div class="v"><?php echo number_format($savedResources); ?></div><div class="l">Saved resources</div></div>
    <div class="kpi"><div class="v"><?php echo number_format($newPublicUsers); ?></div><div class="l">New public users</div></div>
  </div>

  <h2>Events by type</h2>
  <div class="card">
    <?php if (!$byType): ?><p class="text-muted">No events recorded in this period.</p><?php endif; ?>
    <?php foreach ($byType as $r):
      $pct = round(100 * (int)$r['c'] / $maxType);
    ?>
      <div style="display:flex;align-items:center;gap:var(--sp-3);margin-bottom:var(--sp-2)">
        <div style="flex:0 0 200px;font-size:0.88rem"><?php echo e($r['event_type']); ?></div>
        <div style="flex:1;background:var(--surface-2);border-radius:var(--r-sm);overflow:hidden;height:24px">
          <div style="height:100%;width:<?php echo $pct; ?>%;background:linear-gradient(90deg,var(--navy-800),var(--gold-500))"></div>
        </div>
        <div style="flex:0 0 80px;text-align:right;font-variant-numeric:tabular-nums;font-weight:600"><?php echo number_format((int)$r['c']); ?></div>
      </div>
    <?php endforeach; ?>
  </div>

<?php elseif ($tab === 'zero'): ?>
  <p class="text-muted">These queries returned no results — they reveal gaps in coverage or common misspellings worth redirecting.</p>
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>Query</th><th>Times searched</th><th>Last seen</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="wrap"><strong><?php echo e($r['query']); ?></strong></td>
          <td class="num"><?php echo number_format((int)$r['c']); ?></td>
          <td class="nowrap"><?php echo e($r['last_seen']); ?></td>
          <td class="nowrap"><a class="btn btn-sm btn-ghost" href="/discover?q=<?php echo urlencode($r['query']); ?>" target="_blank">Try on site →</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="4" class="text-center text-muted">No zero-result searches in this period. 🎉</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($tab === 'popular_resources'): ?>
  <p class="text-muted">Top 20 most-viewed directory entries (all time — view_count).</p>
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>#</th><th>Organisation</th><th>Location</th><th>Views</th><th>Featured</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td class="num"><?php echo $i + 1; ?></td>
          <td class="wrap"><a href="/admin/directory_edit.php?id=<?php echo (int)$r['id']; ?>"><?php echo e($r['organization_name']); ?></a></td>
          <td class="nowrap"><?php echo e($r['city'] . ', ' . $r['country']); ?></td>
          <td class="num"><?php echo number_format((int)$r['view_count']); ?></td>
          <td class="nowrap"><?php echo (int)$r['is_featured'] ? '★' : ''; ?></td>
          <td class="nowrap"><a class="btn btn-sm btn-ghost" href="/discover/resource/<?php echo e($r['record_id']); ?>" target="_blank">View →</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted">No published entries yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($tab === 'popular_searches'): ?>
  <p class="text-muted">Top 100 searches in the selected period, with their aggregate result counts.</p>
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>Query</th><th>Times searched</th><th>Total results served</th><th>Last seen</th><th>Try</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="wrap"><strong><?php echo e($r['query']); ?></strong></td>
          <td class="num"><?php echo number_format((int)$r['c']); ?></td>
          <td class="num"><?php echo number_format((int)$r['total_results']); ?></td>
          <td class="nowrap"><?php echo e($r['last_seen']); ?></td>
          <td class="nowrap"><a class="btn btn-sm btn-ghost" href="/discover?q=<?php echo urlencode($r['query']); ?>" target="_blank">→</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted">No searches recorded.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php
echo $cms->footer();
