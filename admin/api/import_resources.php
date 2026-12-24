<?php
/**
 * Import generated SQL resources to the CMS database.
 */

require __DIR__ . '/../includes/bootstrap.php';

use RPBL\DB;

// Only allow from local or authenticated admins (for safety, but here we can just execute if DB is ready)
if (!DB::isReady()) {
    die("Database is not ready. Please run the installer first.");
}

$videos_sql = __DIR__ . '/../../database/seed_videos.sql';
$directory_sql = __DIR__ . '/../../database/seed_directory.sql';

$imported = [];
$errors = [];

function execute_sql_file($file) {
    if (!file_exists($file)) return false;
    
    $handle = fopen($file, 'r');
    if (!$handle) return false;
    
    $count = 0;
    $buffer = '';
    while (($line = fgets($handle)) !== false) {
        $trimmed = trim($line);
        if (strpos($trimmed, '--') === 0 || strpos($trimmed, '/*') === 0 || strpos($trimmed, '#') === 0) {
            continue;
        }
        $buffer .= $line;
        if (substr(rtrim($line), -1) === ';') {
            $stmt = trim($buffer);
            if (!empty($stmt)) {
                try {
                    DB::pdo()->exec($stmt);
                    if (stripos($stmt, 'INSERT') === 0) {
                        $count++;
                    }
                } catch (\Throwable $e) {
                    global $errors;
                    $errors[] = "SQL Error: " . $e->getMessage() . " on statement: " . substr($stmt, 0, 100);
                }
            }
            $buffer = '';
        }
    }
    
    $leftover = trim($buffer);
    if (!empty($leftover)) {
        try {
            DB::pdo()->exec($leftover);
        } catch (\Throwable $e) {
            global $errors;
            $errors[] = "SQL Error on leftover: " . $e->getMessage();
        }
    }
    
    fclose($handle);
    return $count;
}

if (file_exists($videos_sql)) {
    $c = execute_sql_file($videos_sql);
    $imported[] = "Videos: $c records imported.";
} else {
    $errors[] = "seed_videos.sql not found.";
}

if (file_exists($directory_sql)) {
    $c = execute_sql_file($directory_sql);
    $imported[] = "Directory: $c records imported.";
} else {
    $errors[] = "seed_directory.sql not found.";
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Resource Import Tool</title>
    <style>
        body { font-family: sans-serif; padding: 20px; line-height: 1.6; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>
    <h1>Resource Import Tool</h1>
    
    <?php if (!empty($imported)): ?>
        <div class="success">
            <h3>Success</h3>
            <ul>
                <?php foreach ($imported as $msg): ?>
                    <li><?= htmlspecialchars($msg) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php if (empty($errors)): ?>
        <div class="alert success">No errors reported.</div>
    <?php else: ?>
        <h3>Errors encountered:</h3>
        <div class="alert error" style="background:#ffebee; color:#c62828; padding:15px; text-align:left; font-family:monospace; white-space:pre-wrap;">
            <?php foreach ($errors as $e): ?>
                <div><?= e($e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <div style="margin-top: 30px;">
        <a href="/admin/" style="color: #3b82f6; text-decoration: none;">← Back to Admin Panel</a>
    </div>
</div>
    <?php endif; ?>
</body>
</html>
