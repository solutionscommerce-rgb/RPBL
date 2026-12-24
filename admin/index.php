<?php
/** CMS Dashboard — KPI cards + recent activity */
require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }

try {
  $publishedDir = (int)DB::scalar("SELECT COUNT(*) FROM directory_entries WHERE publication_status='published'");
  $draftDir = (int)DB::scalar("SELECT COUNT(*) FROM directory_entries WHERE publication_status='draft'");
  $reviewDir = (int)DB::scalar("SELECT COUNT(*) FROM directory_entries WHERE publication_status='review'");
  $archivedDir = (int)DB::scalar("SELECT COUNT(*) FROM directory_entries WHERE publication_status='archived'");
  $totalDir = $publishedDir + $draftDir + $reviewDir + $archivedDir;
  $countries = (int)DB::scalar("SELECT COUNT(DISTINCT country) FROM directory_entries WHERE country <> ''");
  $trials = (int)DB::scalar("SELECT COUNT(*) FROM clinical_trials");
  $trialSites = (int)DB::scalar("SELECT COUNT(*) FROM clinical_trial_sites");
  $searches = (int)DB::scalar("SELECT COUNT(*) FROM search_analytics WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
  $zeroResults = (int)DB::scalar("SELECT COUNT(*) FROM search_analytics WHERE result_count=0 AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
  $resourceViews = (int)DB::scalar("SELECT SUM(view_count) FROM directory_entries");
  $outboundClicks = (int)DB::scalar("SELECT COUNT(*) FROM analytics_events WHERE event_type IN ('website_click','phone_click','email_click','whatsapp_click','maps_click') AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
  $candidates = (int)DB::scalar("SELECT COUNT(*) FROM candidate_review WHERE current_status IN ('unresolved','investigating')");
  $unreviewedLeads = (int)DB::scalar("SELECT COUNT(*) FROM related_trial_leads WHERE review_status='unreviewed'");
  $pendingImports = (int)DB::scalar("SELECT COUNT(*) FROM import_rows WHERE processing_status='pending'");
  $recentImportErrors = (int)DB::scalar("SELECT COUNT(*) FROM import_rows WHERE processing_status='rejected' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
  $supportNew = (int)DB::scalar("SELECT COUNT(*) FROM support_requests WHERE status='new'");
  $publicUsers = (int)DB::scalar("SELECT COUNT(*) FROM public_users");
  $savedCount = (int)DB::scalar("SELECT COUNT(*) FROM saved_resources");
} catch (\Throwable $e) {
  // If DB not yet set up, show 0s with an alert
  $publishedDir = $draftDir = $reviewDir = $archivedDir = $totalDir = $countries = $trials = $trialSites = $searches = $zeroResults = $resourceViews = $outboundClicks = $candidates = $unreviewedLeads = $pendingImports = $recentImportErrors = $supportNew = $publicUsers = $savedCount = 0;
}

$cms = new CMSLayout('Dashboard', 'dashboard');
echo $cms->header();
?>
<h1>Welcome back, <?php echo e(Auth::user()['name'] ?? 'Owner'); ?></h1>
<p class="text-muted">Here's what's happening with the RP Beyond Limits directory today.</p>

<?php if (!$publishedDir): ?>
  <div class="alert alert-warning">
    <strong>Database not initialised.</strong> The CMS cannot see any directory data yet.
    Please run the schema + data import — see <a href="/admin/system.php">System Status</a> for instructions.
  </div>
<?php endif; ?>

<div class="kpi-grid">
  <div class="kpi"><div class="v"><?php echo number_format($publishedDir); ?></div><div class="l">Published directory resources</div></div>
  <div class="kpi"><div class="v"><?php echo number_format($draftDir + $reviewDir); ?></div><div class="l">Awaiting review</div></div>
  <div class="kpi"><div class="v"><?php echo number_format($countries); ?></div><div class="l">Countries covered</div></div>
  <div class="kpi"><div class="v"><?php echo number_format($trials); ?></div><div class="l">Clinical trials</div></div>
  <div class="kpi"><div class="v"><?php echo number_format($trialSites); ?></div><div class="l">Trial site contacts</div></div>
  <div class="kpi"><div class="v"><?php echo number_format($searches); ?></div><div class="l">Directory searches (7d)</div></div>
  <div class="kpi"><div class="v"><?php echo number_format($zeroResults); ?></div><div class="l">Zero-result searches (7d)</div></div>
  <div class="kpi"><div class="v"><?php echo number_format($resourceViews); ?></div><div class="l">Total resource views</div></div>
  <div class="kpi"><div class="v"><?php echo number_format($outboundClicks); ?></div><div class="l">Outbound clicks (7d)</div></div>
  <div class="kpi"><div class="v"><?php echo number_format($candidates); ?></div><div class="l">Pending candidates</div></div>
  <div class="kpi"><div class="v"><?php echo number_format($unreviewedLeads); ?></div><div class="l">Unreviewed trial leads</div></div>
  <div class="kpi"><div class="v"><?php echo number_format($supportNew); ?></div><div class="l">New support requests</div></div>
</div>

<h2>Quick actions</h2>
<div class="kpi-grid">
  <a class="card" href="/admin/directory_edit.php"><strong>Add directory resource</strong><p class="text-muted">Create a new published or draft entry</p></a>
  <a class="card" href="/admin/imports.php"><strong>Import workbook</strong><p class="text-muted">Upload an updated Excel file</p></a>
  <a class="card" href="/admin/content.php?type=articles"><strong>Write article</strong><p class="text-muted">Add educational content</p></a>
  <a class="card" href="/admin/analytics.php?tab=zero"><strong>Review zero-result searches</strong><p class="text-muted">Identify coverage gaps</p></a>
  <a class="card" href="/admin/support.php"><strong>Respond to support requests</strong><p class="text-muted"><?php echo $supportNew; ?> new</p></a>
  <a class="card" href="/admin/settings.php"><strong>Settings &amp; feature flags</strong><p class="text-muted">Site config and toggles</p></a>
</div>

<h2>Jobs requiring attention</h2>
<div class="card">
  <ul style="list-style:none;padding:0;margin:0">
    <?php if ($draftDir + $reviewDir > 0): ?>
      <li style="padding:var(--sp-2) 0;border-bottom:1px solid var(--border)"><a href="/admin/directory.php?status=draft"><?php echo $draftDir + $reviewDir; ?> directory resources need review →</a></li>
    <?php endif; ?>
    <?php if ($candidates > 0): ?>
      <li style="padding:var(--sp-2) 0;border-bottom:1px solid var(--border)"><a href="/admin/research.php?tab=candidates"><?php echo $candidates; ?> candidates in review queue →</a></li>
    <?php endif; ?>
    <?php if ($unreviewedLeads > 0): ?>
      <li style="padding:var(--sp-2) 0;border-bottom:1px solid var(--border)"><a href="/admin/trials.php?tab=leads"><?php echo $unreviewedLeads; ?> unreviewed related trial leads →</a></li>
    <?php endif; ?>
    <?php if ($recentImportErrors > 0): ?>
      <li style="padding:var(--sp-2) 0;border-bottom:1px solid var(--border)"><a href="/admin/imports.php?tab=errors"><?php echo $recentImportErrors; ?> recent import errors →</a></li>
    <?php endif; ?>
    <?php if ($supportNew > 0): ?>
      <li style="padding:var(--sp-2) 0;border-bottom:1px solid var(--border)"><a href="/admin/support.php"><?php echo $supportNew; ?> new support requests →</a></li>
    <?php endif; ?>
    <?php if (!($draftDir + $reviewDir + $candidates + $unreviewedLeads + $recentImportErrors + $supportNew)): ?>
      <li style="padding:var(--sp-2) 0;color:var(--text-muted)">No pending jobs. Everything looks healthy.</li>
    <?php endif; ?>
  </ul>
</div>
<?php
echo $cms->footer();
