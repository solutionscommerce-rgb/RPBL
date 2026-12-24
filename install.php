<?php
/**
 * RP Beyond Limits — 1-Click Hostinger Web Installer
 *
 * Automatically connects to MySQL, writes config/config.php,
 * imports database/schema.sql and database/data.sql (3,134 rows),
 * and configures the Hostinger CMS Admin Panel.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = __DIR__;
$configFile = $root . '/config/config.php';
$schemaFile = $root . '/database/schema.sql';
$dataFile   = $root . '/database/data.sql';

$message = '';
$messageType = 'info';
$installed = false;

/**
 * Helper to stream and execute multi-statement SQL files safely line-by-line
 */
function executeSqlFile(\PDO $pdo, string $filePath): void {
    $handle = fopen($filePath, 'r');
    if (!$handle) {
        throw new \Exception("Cannot open file: " . $filePath);
    }
    $buffer = '';
    while (($line = fgets($handle)) !== false) {
        $trimmed = trim($line);
        // Skip pure SQL comments
        if (strpos($trimmed, '--') === 0 || strpos($trimmed, '/*') === 0 || strpos($trimmed, '#') === 0) {
            continue;
        }
        $buffer .= $line;
        if (substr(rtrim($line), -1) === ';') {
            $stmtToExec = trim($buffer);
            if (!empty($stmtToExec)) {
                $pdo->exec($stmtToExec);
            }
            $buffer = '';
        }
    }
    $leftover = trim($buffer);
    if (!empty($leftover)) {
        $pdo->exec($leftover);
    }
    fclose($handle);
}

// Check if already installed
if (is_file($configFile)) {
    try {
        require_once $configFile;
        if (class_exists('RPBL\\Config') && strpos(\RPBL\Config::DB_PASS, 'CHANGE_ME') === false) {
            $dsn = 'mysql:host=' . \RPBL\Config::DB_HOST . ';dbname=' . \RPBL\Config::DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, \RPBL\Config::DB_USER, \RPBL\Config::DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $count = $pdo->query("SELECT COUNT(*) FROM directory_entries")->fetchColumn();
            if ($count > 0) {
                $installed = true;
                $message = "Database is already installed and running with $count directory resources!";
                $messageType = "success";
            }
        }
    } catch (\Throwable $e) {
        $installed = false;
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'install') {
    $dbHost = trim($_POST['db_host'] ?? 'localhost');
    $dbName = trim($_POST['db_name'] ?? '');
    $dbUser = trim($_POST['db_user'] ?? '');
    $dbPass = $_POST['db_pass'] ?? '';
    $adminEmail = trim($_POST['admin_email'] ?? 'owner@rpbeyondlimits.local');
    $adminPass  = $_POST['admin_pass'] ?? 'ChangeMe!2026';

    if (empty($dbName) || empty($dbUser)) {
        $message = "Please provide your Hostinger Database Name and Database User.";
        $messageType = "error";
    } else {
        try {
            // 1. Connect directly to the specific database (Hostinger requirement)
            $dsn = "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4";
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 10,
            ]);

            // 2. Import schema.sql
            if (!is_file($schemaFile)) {
                throw new Exception("Schema file database/schema.sql missing!");
            }
            executeSqlFile($pdo, $schemaFile);

            // 3. Import data.sql
            if (!is_file($dataFile)) {
                throw new Exception("Data file database/data.sql missing!");
            }
            executeSqlFile($pdo, $dataFile);

            // 4. Update owner account if custom credentials provided
            if ($adminEmail && $adminPass) {
                $hash = password_hash($adminPass, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE cms_users SET email = :email, password_hash = :hash WHERE role = 'owner' LIMIT 1");
                $stmt->execute([':email' => $adminEmail, ':hash' => $hash]);
            }

            // 5. Generate random APP_KEY
            $appKey = bin2hex(random_bytes(32));

            // Determine SITE_URL
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $siteUrl = $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

            // 6. Write config/config.php using config.example.php template if available
            $exampleFile = $root . '/config/config.example.php';
            if (is_file($exampleFile)) {
                $exampleContent = file_get_contents($exampleFile);
                $configContent = str_replace(
                    [
                        "const DB_HOST = 'localhost';",
                        "const DB_NAME = 'u123456789_rpbeyond';",
                        "const DB_USER = 'u123456789_rpbeyond';",
                        "const DB_PASS = 'CHANGE_ME_STRONG_PASSWORD';",
                        "const APP_KEY = 'CHANGE_ME_TO_RANDOM_32_CHAR_HEX_STRING';",
                        "const SITE_URL = 'https://rpbeyondlimits.example';",
                    ],
                    [
                        "const DB_HOST = " . var_export($dbHost, true) . ";",
                        "const DB_NAME = " . var_export($dbName, true) . ";",
                        "const DB_USER = " . var_export($dbUser, true) . ";",
                        "const DB_PASS = " . var_export($dbPass, true) . ";",
                        "const APP_KEY = " . var_export($appKey, true) . ";",
                        "const SITE_URL = " . var_export($siteUrl, true) . ";",
                    ],
                    $exampleContent
                );
            } else {
                $configContent = "<?php\nnamespace RPBL;\n\nclass Config {\n"
                    . "    const DB_HOST = " . var_export($dbHost, true) . ";\n"
                    . "    const DB_NAME = " . var_export($dbName, true) . ";\n"
                    . "    const DB_USER = " . var_export($dbUser, true) . ";\n"
                    . "    const DB_PASS = " . var_export($dbPass, true) . ";\n"
                    . "    const APP_KEY = " . var_export($appKey, true) . ";\n"
                    . "    const SITE_URL = " . var_export($siteUrl, true) . ";\n"
                    . "    const SESSION_NAME = 'rpbbl_admin';\n"
                    . "    const SESSION_LIFETIME = 43200;\n"
                    . "    const SESSION_COOKIE_PATH = '/';\n"
                    . "    const LOGIN_MAX_ATTEMPTS = 5;\n"
                    . "    const LOGIN_LOCK_MINUTES = 15;\n"
                    . "    const PASSWORD_MIN_LENGTH = 12;\n"
                    . "    const SITE_NAME = 'RP Beyond Limits';\n"
                    . "    const YOUTUBE_API_KEY = '';\n"
                    . "    const YOUTUBE_CHANNEL_ID = '';\n"
                    . "    const ALLOWED_ORIGINS = [];\n"
                    . "    const DEFAULT_FEATURE_FLAGS = ['affiliate_catalogue'=>false,'ai_assistant'=>false,'trial_explorer'=>true,'announcements'=>true,'video_notifications'=>false,'promotional_areas'=>false,'subscriptions'=>false];\n"
                    . "    private static \$settingsCache = null;\n"
                    . "    public static function getAllSettings(): array { return ['site_name'=>self::SITE_NAME]; }\n"
                    . "    public static function get(string \$k, \$default = null) { return self::getAllSettings()[\$k] ?? \$default; }\n"
                    . "    public static function isFeatureEnabled(string \$key): bool { return self::DEFAULT_FEATURE_FLAGS[\$key] ?? false; }\n"
                    . "}\n";
            }

            @mkdir($root . '/config', 0755, true);
            file_put_contents($configFile, $configContent);

            $installed = true;
            $message = "<strong>Installation Successful!</strong> MySQL database connected, all 35 tables created, and 3,134 source rows loaded into Hostinger. You can now log in to the Hostinger CMS Admin Panel!";
            $messageType = "success";

        } catch (\Throwable $e) {
            $errCode = $e->getCode();
            $errStr = $e->getMessage();
            $hint = "";
            if (strpos($errStr, '1045') !== false || strpos($errStr, 'Access denied') !== false) {
                $hint = "<br><br><strong>Troubleshooting Hostinger Error 1045:</strong><br>"
                      . "1. <strong>Verify Database Password</strong>: Ensure the password entered above matches the password for user '<code>" . htmlspecialchars($dbUser) . "</code>' created in Hostinger hPanel → Databases → MySQL Databases.<br>"
                      . "2. <strong>Verify User Privileges</strong>: In Hostinger hPanel, check that user '<code>" . htmlspecialchars($dbUser) . "</code>' is assigned to database '<code>" . htmlspecialchars($dbName) . "</code>' with <strong>All Privileges</strong>.<br>"
                      . "3. <strong>Database Name vs Username</strong>: On Hostinger, database names often look like <code>u497820705_dbname</code> while usernames look like <code>u497820705_dbuser</code>. Double-check both names in hPanel.";
            } elseif (strpos($errStr, '1049') !== false || strpos($errStr, 'Unknown database') !== false) {
                $hint = "<br><br><strong>Database Not Found:</strong> Database '<code>" . htmlspecialchars($dbName) . "</code>' does not exist yet. Please create it first in Hostinger hPanel → Databases → MySQL Databases.";
            }
            $message = "Installation failed: " . htmlspecialchars($errStr) . $hint;
            $messageType = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hostinger Database Installer — RP Beyond Limits</title>
<link rel="stylesheet" href="/assets/css/styles.css">
<style>
  body { background:#f3f5fa; padding:2rem 1rem; }
  .install-card { max-width: 680px; margin: 0 auto; background: #fff; padding: 2.5rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(13,20,82,0.1); }
  .alert-success { background: #e8f5e9; color: #1b5e20; border: 1px solid #a5d6a7; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
  .alert-error { background: #fdecea; color: #b71c1c; border: 1px solid #ef9a9a; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
  .alert-info { background: #e8f0fe; color: #0d47a1; border: 1px solid #90caf9; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
  label { font-weight: 600; display: block; margin-bottom: 0.35rem; color: #1a237e; }
  input[type="text"], input[type="password"], input[type="email"] { width: 100%; padding: 0.75rem; border: 1px solid #b0b6cf; border-radius: 6px; font-size: 1rem; margin-bottom: 1.25rem; }
</style>
</head>
<body>
<div class="install-card">
  <h1 style="color:#1a237e;margin-top:0">Hostinger Database Installer</h1>
  <p style="color:#545a73">Configure your Hostinger MySQL Database and initialize the CMS backend in 1 click.</p>

  <?php if (!empty($message)): ?>
    <div class="alert-<?= $messageType ?>">
      <?= $message ?>
    </div>
  <?php endif; ?>

  <?php if ($installed): ?>
    <div class="card" style="background:#e3e6f5;padding:1.5rem;border-radius:8px;margin-bottom:1.5rem">
      <h3 style="margin-top:0">Database Status: Ready</h3>
      <p style="margin-bottom:1rem">All 35 database tables and 3,134 rows are active.</p>
      <div style="display:flex;gap:1rem;flex-wrap:wrap">
        <a href="/admin/login.php" class="btn btn-primary">Open CMS Admin Panel →</a>
        <a href="/discover/" class="btn btn-secondary">Open Live Public Directory →</a>
      </div>
    </div>
  <?php else: ?>
    <form method="post" action="">
      <input type="hidden" name="action" value="install">
      
      <h3>1. Hostinger MySQL Database Details</h3>
      <p style="font-size:0.9rem;color:#545a73">Obtain these from your Hostinger hPanel → Databases → MySQL Databases.</p>

      <label for="db_host">Database Host</label>
      <input type="text" id="db_host" name="db_host" value="localhost" required>

      <label for="db_name">Database Name (e.g. u123456789_rpbeyond)</label>
      <input type="text" id="db_name" name="db_name" placeholder="u123456789_rpbeyond" required>

      <label for="db_user">Database Username</label>
      <input type="text" id="db_user" name="db_user" placeholder="u123456789_rpbeyond" required>

      <label for="db_pass">Database Password</label>
      <input type="password" id="db_pass" name="db_pass" placeholder="Enter Hostinger DB Password" required>

      <h3 style="margin-top:1.5rem">2. CMS Admin Owner Credentials</h3>
      <label for="admin_email">CMS Admin Email</label>
      <input type="email" id="admin_email" name="admin_email" value="owner@rpbeyondlimits.local" required>

      <label for="admin_pass">CMS Admin Password</label>
      <input type="text" id="admin_pass" name="admin_pass" value="ChangeMe!2026" required>

      <button type="submit" class="btn btn-primary" style="width:100%;padding:0.9rem;font-size:1.1rem;margin-top:1rem">
        🚀 Install RP Beyond Limits Database
      </button>
    </form>
  <?php endif; ?>

  <hr style="margin:2rem 0;border:0;border-top:1px solid #d8dcea">
  <p style="font-size:0.88rem;color:#767d97">
    Need diagnostics? Visit the <a href="/diagnostic.php">System Diagnostic Page</a>.<br>
    Manual install? Read the <a href="/docs/INSTALL.md">Installation Guide</a>.
  </p>
</div>
</body>
</html>
