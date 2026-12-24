<?php
/**
 * RP Beyond Limits — Public diagnostic page
 * No auth, no DB required. Use this to debug installation issues.
 * Safe to delete after install is verified.
 */

// Don't bootstrap yet — we want to test bootstrap itself
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '0');

$root = __DIR__;
$isAdminRoot = is_dir($root . '/admin/includes');
if (!$isAdminRoot) {
    // Maybe we're in admin/ already
    $root = dirname($root);
}

$checks = [];
$ok = true;

// 1. PHP version
$phpVersion = PHP_VERSION;
$phpOk = version_compare($phpVersion, '8.1.0', '>=');
$checks[] = ['name' => 'PHP version', 'ok' => $phpOk, 'value' => $phpVersion, 'expected' => '8.1+'];
if (!$phpOk) $ok = false;

// 2. Required PHP extensions
$exts = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'openssl', 'session', 'fileinfo', 'simplexml', 'xml', 'curl'];
foreach ($exts as $ext) {
    $loaded = extension_loaded($ext);
    $checks[] = ['name' => "Extension: $ext", 'ok' => $loaded, 'value' => $loaded ? 'loaded' : 'MISSING', 'expected' => 'loaded'];
    if (!$loaded) $ok = false;
}

// 3. config.php exists
$configPath = $root . '/config/config.php';
$configExists = is_file($configPath);
$checks[] = ['name' => 'config/config.php exists', 'ok' => $configExists, 'value' => $configExists ? 'yes' : 'NO — only config.example.php present', 'expected' => 'yes'];
if (!$configExists) $ok = false;

// 4. Load config (if exists)
$dbConfigured = false;
$dbConfigReason = '';
if ($configExists) {
    try {
        require $configPath;
        if (class_exists('RPBL\\Config')) {
            $pass = \RPBL\Config::DB_PASS;
            $name = \RPBL\Config::DB_NAME;
            if (strpos($pass, 'CHANGE_ME') !== false) {
                $dbConfigured = false;
                $dbConfigReason = 'config.php still has placeholder DB_PASS (CHANGE_ME_...) — edit with real DB password';
            } elseif ($name === 'u123456789_rpbeyond') {
                $dbConfigured = false;
                $dbConfigReason = 'config.php still has placeholder DB_NAME (u123456789_rpbeyond) — edit with real DB name from Hostinger';
            } else {
                $dbConfigured = true;
            }
        } else {
            $dbConfigured = false;
            $dbConfigReason = 'RPBL\\Config class not found in config.php';
        }
    } catch (\Throwable $e) {
        $dbConfigured = false;
        $dbConfigReason = 'config.php has syntax error: ' . $e->getMessage();
    }
    $checks[] = ['name' => 'config.php has real DB credentials', 'ok' => $dbConfigured, 'value' => $dbConfigured ? 'configured' : $dbConfigReason, 'expected' => 'real DB credentials'];
    if (!$dbConfigured) $ok = false;
}

// 5. Try DB connection
$dbConnected = false;
$dbError = '';
if ($dbConfigured) {
    try {
        $dsn = 'mysql:host=' . \RPBL\Config::DB_HOST . ';dbname=' . \RPBL\Config::DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, \RPBL\Config::DB_USER, \RPBL\Config::DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        $dbConnected = true;
        $checks[] = ['name' => 'MySQL connection', 'ok' => true, 'value' => 'connected', 'expected' => 'connected'];
    } catch (\Throwable $e) {
        $dbError = $e->getMessage();
        $checks[] = ['name' => 'MySQL connection', 'ok' => false, 'value' => $dbError, 'expected' => 'connectable'];
        $ok = false;
    }
}

// 6. Check schema imported
if ($dbConnected) {
    try {
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $required = ['directory_entries', 'clinical_trials', 'clinical_trial_sites', 'cms_users', 'app_settings', 'feature_flags', 'import_batches', 'import_rows', 'country_coverage', 'candidate_review'];
        foreach ($required as $t) {
            $has = in_array($t, $tables, true);
            $checks[] = ['name' => "Table: $t", 'ok' => $has, 'value' => $has ? 'present' : 'MISSING', 'expected' => 'present'];
            if (!$has) $ok = false;
        }
        // 7. Data imported?
        if (in_array('directory_entries', $tables, true)) {
            $count = (int)$pdo->query("SELECT COUNT(*) FROM directory_entries")->fetchColumn();
            $checks[] = ['name' => 'directory_entries row count', 'ok' => $count > 0, 'value' => "$count rows", 'expected' => '762 (or more)'];
            if ($count === 0) $ok = false;
        }
        if (in_array('clinical_trials', $tables, true)) {
            $count = (int)$pdo->query("SELECT COUNT(*) FROM clinical_trials")->fetchColumn();
            $checks[] = ['name' => 'clinical_trials row count', 'ok' => $count > 0, 'value' => "$count rows", 'expected' => '275'];
            if ($count === 0) $ok = false;
        }
        if (in_array('cms_users', $tables, true)) {
            $count = (int)$pdo->query("SELECT COUNT(*) FROM cms_users")->fetchColumn();
            $checks[] = ['name' => 'cms_users row count', 'ok' => $count > 0, 'value' => "$count rows", 'expected' => '1+ (default owner)'];
            if ($count === 0) $ok = false;
        }
    } catch (\Throwable $e) {
        $checks[] = ['name' => 'Schema check', 'ok' => false, 'value' => $e->getMessage(), 'expected' => 'all required tables present'];
        $ok = false;
    }
}

// 8. .htaccess present
$htaccessPath = $root . '/.htaccess';
$htaccessExists = is_file($htaccessPath);
$checks[] = ['name' => '.htaccess exists', 'ok' => $htaccessExists, 'value' => $htaccessExists ? 'yes' : 'MISSING', 'expected' => 'yes'];
if (!$htaccessExists) $ok = false;

// 9. schema.sql + data.sql present
$schemaExists = is_file($root . '/database/schema.sql');
$dataExists = is_file($root . '/database/data.sql');
$checks[] = ['name' => 'database/schema.sql exists', 'ok' => $schemaExists, 'value' => $schemaExists ? 'yes' : 'MISSING', 'expected' => 'yes'];
$checks[] = ['name' => 'database/data.sql exists', 'ok' => $dataExists, 'value' => $dataExists ? 'yes' : 'MISSING', 'expected' => 'yes'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Diagnostic — RP Beyond Limits</title>
<style>
  body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; background: #f5f6fa; color: #1a1d2e; line-height: 1.5; padding: 1rem; }
  h1 { color: #1a237e; }
  .summary { background: #fff; border: 1px solid #d8dcea; border-left: 4px solid; padding: 1rem; margin-bottom: 1rem; border-radius: 8px; }
  .summary.ok { border-left-color: #1b5e20; background: #e8f5e9; color: #1b5e20; }
  .summary.bad { border-left-color: #b71c1c; background: #fdecea; color: #b71c1c; }
  table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
  th, td { padding: 0.5rem 0.75rem; text-align: left; border-bottom: 1px solid #d8dcea; font-size: 0.9rem; }
  th { background: #1a237e; color: #fff; font-weight: 600; }
  td.ok { color: #1b5e20; font-weight: 600; }
  td.bad { color: #b71c1c; font-weight: 600; }
  .value { font-family: "SF Mono", Consolas, monospace; font-size: 0.85rem; word-break: break-word; }
  .container { max-width: 900px; margin: 0 auto; }
  .next-steps { background: #e3e6f5; padding: 1rem; border-radius: 8px; margin-top: 1rem; }
  .next-steps h2 { margin-top: 0; color: #1a237e; }
  .next-steps ol { padding-left: 1.5rem; }
  .next-steps li { margin-bottom: 0.5rem; }
  code { background: #1a1d2e; color: #f3f4fb; padding: 2px 6px; border-radius: 3px; font-size: 0.85rem; }
  pre { background: #1a1d2e; color: #f3f4fb; padding: 1rem; border-radius: 6px; overflow-x: auto; font-size: 0.85rem; }
  a.btn { display: inline-block; background: #c9a227; color: #1a237e; padding: 0.5rem 1rem; text-decoration: none; border-radius: 4px; font-weight: 600; margin: 0.25rem 0; }
</style>
</head>
<body>
<div class="container">
<h1>RP Beyond Limits — Diagnostic</h1>

<div class="summary <?php echo $ok ? 'ok' : 'bad'; ?>">
  <?php if ($ok): ?>
    <strong>✓ All checks passed.</strong> The application should be fully functional.
    Visit the <a href="/">homepage</a> or <a href="/admin/login.php">CMS login</a>.
  <?php else: ?>
    <strong>⚠ Some checks failed.</strong> See below for what needs fixing.
  <?php endif; ?>
</div>

<table>
  <thead>
    <tr><th style="width:40%">Check</th><th style="width:10%">Status</th><th style="width:30%">Found</th><th style="width:20%">Expected</th></tr>
  </thead>
  <tbody>
  <?php foreach ($checks as $c): ?>
    <tr>
      <td><?php echo htmlspecialchars($c['name']); ?></td>
      <td class="<?php echo $c['ok'] ? 'ok' : 'bad'; ?>"><?php echo $c['ok'] ? '✓ OK' : '✗ FAIL'; ?></td>
      <td class="value"><?php echo htmlspecialchars($c['value']); ?></td>
      <td class="value"><?php echo htmlspecialchars($c['expected']); ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<?php if (!$ok): ?>
<div class="next-steps">
<h2>How to fix</h2>
<ol>
  <?php if (!$configExists): ?>
    <li>
      <strong>Create config/config.php</strong> from the example file:
      <pre>cp config/config.example.php config/config.php</pre>
      Then edit <code>config/config.php</code> in File Manager and fill in your real Hostinger DB credentials:
      <pre>const DB_NAME = 'your_real_db_name';
const DB_USER = 'your_real_db_user';
const DB_PASS = 'your_real_db_password';</pre>
    </li>
  <?php endif; ?>
  <?php if ($configExists && !$dbConfigured): ?>
    <li>
      <strong>Edit config/config.php</strong> — open it in File Manager and replace the placeholder DB credentials with your real Hostinger DB name, user, and password. (You can find these in hPanel → Databases → MySQL Databases.)
    </li>
  <?php endif; ?>
  <?php if ($configExists && $dbConfigured && !$dbConnected): ?>
    <li>
      <strong>Database connection failed.</strong> Verify in hPanel → Databases → MySQL Databases that:
      <ul>
        <li>The database exists</li>
        <li>The user exists and is assigned to the database with <strong>All Privileges</strong></li>
        <li>The DB_HOST is <code>localhost</code> (standard on Hostinger shared hosting)</li>
      </ul>
      Server said: <code><?php echo htmlspecialchars($dbError); ?></code>
    </li>
  <?php endif; ?>
  <?php if ($dbConnected): ?>
    <?php if (in_array('directory_entries', $tables ?? []) === false || (int)($count ?? 0) === 0): ?>
    <li>
      <strong>Database schema + seed data not imported.</strong> In phpMyAdmin:
      <ol>
        <li>Select your database</li>
        <li>Click the <strong>Import</strong> tab</li>
        <li>Upload <code>database/schema.sql</code> first → <strong>Go</strong></li>
        <li>Then upload <code>database/data.sql</code> → <strong>Go</strong></li>
      </ol>
    </li>
    <?php endif; ?>
  <?php endif; ?>
  <li>After making the fix above, <strong>refresh this page</strong> to re-run the checks.</li>
  <li>Once all checks pass, visit <a href="/discover/">the directory</a> and <a href="/learn/">learning centre</a> to verify.</li>
</ol>
</div>
<?php endif; ?>

<p style="margin-top:1rem">
  <a href="/" class="btn">← Back to site</a>
  <a href="/admin/login.php" class="btn" style="background:#1a237e;color:#fff">Admin login</a>
</p>

<p style="color:#545a73;font-size:0.85rem;margin-top:1rem">
  Generated at <?php echo date('Y-m-d H:i:s'); ?>. This page does not require login and is safe to leave accessible during installation. After setup is verified, you may delete <code>diagnostic.php</code> from your web root.
</p>

</div>
</body>
</html>
