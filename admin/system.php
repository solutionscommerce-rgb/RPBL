<?php
/**
 * CMS — System status
 *
 * Shows: app version, DB connection, row counts, latest import batch,
 * schema version, cron & backup instructions.
 *
 * Permission: any signed-in CMS user.
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;
use RPBL\Config;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }

if (!defined('APP_VERSION')) define('APP_VERSION', '1.0.0');

$dbOk = false;
$dbError = null;
try {
  $pdo = DB::pdo();
  $dbOk = true;
} catch (\Throwable $e) {
  $dbError = $e->getMessage();
}

// Counts — wrapped per table so a missing table doesn't break the whole page
function safeCount(string $table, string $where = ''): int {
  try { return (int)DB::scalar("SELECT COUNT(*) FROM {$table}" . ($where ? " WHERE {$where}" : '')); }
  catch (\Throwable $e) { return -1; }
}
function safeOne(string $sql, array $p = []): ?array {
  try { return DB::one($sql, $p); } catch (\Throwable $e) { return null; }
}

$counts = [
  'directory_entries'     => safeCount('directory_entries'),
  'directory_entries (published)' => safeCount('directory_entries', "publication_status='published'"),
  'clinical_trials'        => safeCount('clinical_trials'),
  'clinical_trial_sites'  => safeCount('clinical_trial_sites'),
  'countries'             => safeCount('countries'),
  'candidate_review'      => safeCount('candidate_review'),
  'candidate_review (unresolved)' => safeCount('candidate_review', "current_status IN ('unresolved','investigating')"),
  'related_trial_leads (unreviewed)' => safeCount('related_trial_leads', "review_status='unreviewed'"),
  'import_batches'        => safeCount('import_batches'),
  'import_rows (pending)' => safeCount('import_rows', "processing_status='pending'"),
  'import_rows (rejected)' => safeCount('import_rows', "processing_status='rejected'"),
  'support_requests (new)' => safeCount('support_requests', "status='new'"),
  'public_users'          => safeCount('public_users'),
  'saved_resources'       => safeCount('saved_resources'),
  'audit_log entries'     => safeCount('audit_log'),
];

$latestBatch = safeOne("SELECT id, filename, worksheet, snapshot_date, row_count, accounted_count, status, imported_by, created_at FROM import_batches ORDER BY created_at DESC LIMIT 1");
$schemaVersion = null;
try { $schemaVersion = DB::scalar("SELECT v FROM app_settings WHERE k='schema_version'"); } catch (\Throwable $e) {}

$cms = new CMSLayout('System status', 'system', 'system');
echo $cms->header();
?>
<div class="page-header"><h1>System status</h1></div>

<div class="kpi-grid">
  <div class="kpi"><div class="v" style="font-size:1.1rem"><?php echo APP_VERSION; ?></div><div class="l">App version</div></div>
  <div class="kpi">
    <div class="v" style="font-size:1.1rem;color:<?php echo $dbOk ? 'var(--success)' : 'var(--error)'; ?>"><?php echo $dbOk ? 'Connected' : 'Error'; ?></div>
    <div class="l">Database (<?php echo e(Config::DB_NAME); ?>)</div>
  </div>
  <div class="kpi"><div class="v" style="font-size:1.1rem"><?php echo $schemaVersion ? e($schemaVersion) : '—'; ?></div><div class="l">Schema version</div></div>
  <div class="kpi"><div class="v" style="font-size:1.1rem"><?php echo $dbOk ? e(DB::pdo()->getAttribute(\PDO::ATTR_SERVER_VERSION) ?: '?') : '—'; ?></div><div class="l">MySQL version</div></div>
</div>

<?php if (!$dbOk): ?>
  <div class="alert alert-error" role="alert">
    <strong>Database not reachable.</strong> The CMS is running but cannot connect to MySQL.
    Edit <code>config/config.php</code> with the correct Hostinger credentials (DB name, user, password from hPanel → MySQL Databases).
    <?php if (getenv('RPBL_DEBUG') && $dbError): ?><br><details><summary>Technical detail</summary><pre class="code"><?php echo e($dbError); ?></pre></details><?php endif; ?>
  </div>
<?php endif; ?>

<h2>Record counts</h2>
<div class="card">
  <div class="table-wrap" style="border:0">
    <table class="data recon-table">
      <thead><tr><th>Table</th><th>Rows</th></tr></thead>
      <tbody>
      <?php foreach ($counts as $label => $n): ?>
        <tr>
          <td class="wrap"><?php echo e($label); ?></td>
          <td class="num <?php echo $n >= 0 ? 'ok' : 'fail'; ?>"><?php echo $n >= 0 ? number_format($n) : 'table missing'; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<h2>Latest import batch</h2>
<div class="card">
  <?php if ($latestBatch): ?>
    <div class="stat-row"><span class="label">Batch ID</span><span class="value">#<?php echo (int)$latestBatch['id']; ?></span></div>
    <div class="stat-row"><span class="label">Filename</span><span class="value"><?php echo e($latestBatch['filename']); ?></span></div>
    <div class="stat-row"><span class="label">Worksheet</span><span class="value"><?php echo e($latestBatch['worksheet']); ?></span></div>
    <div class="stat-row"><span class="label">Snapshot date</span><span class="value"><?php echo e($latestBatch['snapshot_date']); ?></span></div>
    <div class="stat-row"><span class="label">Row count</span><span class="value"><?php echo number_format((int)$latestBatch['row_count']); ?></span></div>
    <div class="stat-row"><span class="label">Accounted count</span><span class="value"><?php echo number_format((int)$latestBatch['accounted_count']); ?></span></div>
    <div class="stat-row"><span class="label">Status</span><span class="value"><span class="badge badge-<?php echo $latestBatch['status']==='committed'?'success':'warning'; ?>"><?php echo e($latestBatch['status']); ?></span></span></div>
    <div class="stat-row"><span class="label">Imported by</span><span class="value"><?php echo e($latestBatch['imported_by'] ?? 'system'); ?></span></div>
    <div class="stat-row"><span class="label">Created</span><span class="value"><?php echo e($latestBatch['created_at']); ?></span></div>
  <?php else: ?>
    <p class="text-muted">No import batches recorded yet. Run your first workbook upload via <a href="/admin/imports.php?tab=upload">Data Imports → Upload</a>.</p>
  <?php endif; ?>
</div>

<h2>Server environment</h2>
<div class="card">
  <div class="stat-row"><span class="label">PHP version</span><span class="value"><?php echo PHP_VERSION; ?></span></div>
  <div class="stat-row"><span class="label">Server software</span><span class="value"><?php echo e($_SERVER['SERVER_SOFTWARE'] ?? 'unknown'); ?></span></div>
  <div class="stat-row"><span class="label">Host</span><span class="value"><?php echo e($_SERVER['HTTP_HOST'] ?? php_uname('n')); ?></span></div>
  <div class="stat-row"><span class="label">PhpSpreadsheet</span><span class="value">
    <?php
      $paths = [__DIR__ . '/../vendor/autoload.php', __DIR__ . '/vendor/autoload.php'];
      $found = false;
      foreach ($paths as $p) if (is_file($p)) { try { require_once $p; $found = class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class); break; } catch (\Throwable $e) {} }
      echo $found ? '<span class="badge badge-success">installed</span>' : '<span class="badge badge-warning">not installed (use Python fallback)</span>';
    ?>
  </span></div>
  <div class="stat-row"><span class="label">Max upload size</span><span class="value"><?php echo ini_get('upload_max_filesize'); ?> / post_max <?php echo ini_get('post_max_size'); ?></span></div>
  <div class="stat-row"><span class="label">Debug mode</span><span class="value"><?php echo getenv('RPBL_DEBUG') ? 'on' : 'off'; ?></span></div>
</div>

<h2>Cron configuration (Hostinger)</h2>
<div class="card">
  <p>Scheduled jobs are configured in <strong>hPanel → Advanced → Cron Jobs</strong>. Recommended jobs:</p>
  <pre class="code">0 6 * * *  cd /home/u<?php echo e(getenv('UID') ?: 'XXXX'); ?>/domains/<?php echo e($_SERVER['HTTP_HOST'] ?? 'rpbeyondlimits.example'); ?>/public_html && php admin/cron/daily_tasks.php
*/15 * * * *  cd /home/u<?php echo e(getenv('UID') ?: 'XXXX'); ?>/domains/<?php echo e($_SERVER['HTTP_HOST'] ?? 'rpbeyondlimits.example'); ?>/public_html && php admin/cron/sync_youtube.php
0 3 * * 0  cd /home/u<?php echo e(getenv('UID') ?: 'XXXX'); ?>/domains/<?php echo e($_SERVER['HTTP_HOST'] ?? 'rpbeyondlimits.example'); ?>/public_html && bash scripts/backup_db.sh</pre>
  <p class="text-muted" style="font-size:0.85rem">
    Daily: flag entries needing review, expire announcements, send reminder emails.<br>
    Every 15 min: poll YouTube channel for new videos (requires <code>YOUTUBE_API_KEY</code> in config.php).<br>
    Weekly: dump MySQL + public assets to a tarball for off-site backup.
  </p>
  <p class="text-muted" style="font-size:0.85rem">
    The <code>admin/cron/</code> directory does not exist yet — these are stub scripts to add in a future task.
    Until then, no scheduled jobs are required: the site runs entirely on-demand.
  </p>
</div>

<h2>Backup &amp; restore</h2>
<div class="card">
  <h3 style="margin-top:0">Manual backup</h3>
  <ol>
    <li>In hPanel open <strong>Databases → phpMyAdmin</strong> → your <code><?php echo e(Config::DB_NAME); ?></code> database.</li>
    <li>Click <strong>Export</strong> → choose <em>Custom</em> → select all tables → format <em>SQL</em> → <strong>Go</strong>.</li>
    <li>Save the resulting <code>.sql</code> file somewhere safe (off-site).</li>
    <li>For files: in hPanel <strong>File Manager</strong>, right-click your project folder → <em>Compress</em> → download the <code>.zip</code>.</li>
  </ol>
  <h3>Restore</h3>
  <ol>
    <li>Open phpMyAdmin → your database → <strong>Import</strong> → choose the backup <code>.sql</code> → <strong>Go</strong>.</li>
    <li>Restore files by uploading the <code>.zip</code> via File Manager and extracting it over the existing folder.</li>
  </ol>
</div>

<h2>First-run checklist</h2>
<div class="card">
  <ol>
    <li>✏️ Copy <code>config/config.example.php</code> → <code>config.php</code> and fill in real Hostinger values.</li>
    <li>🔑 Generate a strong <code>APP_KEY</code>: <code>php -r "echo bin2hex(random_bytes(32));"</code></li>
    <li>🗄️ Create the database and run <code>database/schema.sql</code> via phpMyAdmin.</li>
    <li>👤 Insert the first owner account:
<pre class="code">INSERT INTO cms_users (email, name, password_hash, role, is_active)
VALUES ('you@example.com', 'Owner', '<?php echo password_hash('CHANGE_ME', PASSWORD_BCRYPT); ?>', 'owner', 1);</pre>
    </li>
    <li>📥 Import initial data: run <code>database/data.sql</code> via phpMyAdmin.</li>
    <li>🌐 Visit <code>/admin/login.php</code> and sign in.</li>
    <li>📊 Confirm counts on this page are non-zero. If anything shows <em>table missing</em>, re-run schema.sql.</li>
  </ol>
</div>
<?php
echo $cms->footer();
