<?php
/**
 * CMS — Import run (POST handler)
 *
 * Accepts a multipart upload of an .xlsx workbook, validates it,
 * and either:
 *   (a) Processes it with PhpSpreadsheet if available, OR
 *   (b) Saves the file to /admin/uploads/ for the Python pipeline and
 *       instructs the (non-technical) owner how to finish the import
 *       via the bundled `scripts/build_data.py` + phpMyAdmin.
 *
 * Permission: imports.write (tech or owner).
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\Config;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('imports.write');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /admin/imports.php?tab=upload');
  exit;
}
Auth::requireCsrf();

$user = Auth::user();
$userId = (int)($user['id'] ?? 0);

$maxBytes = 50 * 1024 * 1024; // 50 MB

// ---------- Validate upload ----------
$file = $_FILES['file'] ?? null;
if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
  $msg = match ($file['error'] ?? UPLOAD_ERR_NO_FILE) {
    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds the maximum upload size.',
    UPLOAD_ERR_PARTIAL => 'File was only partially uploaded. Please try again.',
    UPLOAD_ERR_NO_FILE => 'No file was selected.',
    default => 'Upload failed (code ' . ($file['error'] ?? -1) . ').',
  };
  redirect('/admin/imports.php?tab=upload&flash=' . urlencode($msg));
}

if ($file['size'] > $maxBytes) {
  redirect('/admin/imports.php?tab=upload&flash=' . urlencode('File is larger than 50 MB. Please split or trim the workbook.'));
}

// Extension + MIME check
$originalName = $file['name'];
$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
$finfo = new \finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']) ?: ($file['type'] ?? '');
if ($ext !== 'xlsx' || !in_array($mime, [
  'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
  'application/zip', // some servers report xlsx as zip
  'application/octet-stream', // Hostinger fallback
], true)) {
  redirect('/admin/imports.php?tab=upload&flash=' . urlencode('Only .xlsx files are accepted.'));
}

// ---------- Save the file to admin/uploads/ ----------
$uploadsDir = __DIR__ . '/uploads';
if (!is_dir($uploadsDir)) @mkdir($uploadsDir, 0755, true);
$safeName = 'import_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.xlsx';
$destPath = $uploadsDir . '/' . $safeName;
if (!@move_uploaded_file($file['tmp_name'], $destPath)) {
  redirect('/admin/imports.php?tab=upload&flash=' . urlencode('Could not store the uploaded file on the server. Check /admin/uploads/ permissions.'));
}

$snapshotDate = trim($_POST['snapshot_date'] ?? '') ?: date('Y-m-d');

// ---------- Record the batch placeholder ----------
$batchId = 0;
try {
  $stmt = DB::pdo()->prepare(
    "INSERT INTO import_batches (filename, worksheet, snapshot_date, status, imported_by) "
    . "VALUES (?, ?, ?, 'pending', ?)"
  );
  $stmt->execute([$originalName, '(pending analysis)', $snapshotDate, $userId]);
  $batchId = (int)DB::pdo()->lastInsertId();
} catch (\Throwable $e) {
  // Even if DB write fails, continue — we'll show the fallback message
}

// ---------- Try PhpSpreadsheet ----------
$phpspreadsheetPaths = [
  __DIR__ . '/../vendor/autoload.php',          // project-local vendor
  __DIR__ . '/vendor/autoload.php',             // admin-local vendor
  __DIR__ . '/../vendor/phpoffice/phpspreadsheet/src/PhpSpreadsheet/autoload.php',
];
$readerAvailable = false;
foreach ($phpspreadsheetPaths as $p) {
  if (is_file($p)) {
    try { require_once $p; $readerAvailable = class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class); break; }
    catch (\Throwable $e) { /* try next */ }
  }
}

if ($readerAvailable) {
  try {
    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($destPath);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($destPath);
    $worksheets = ['Directory', 'Clinical Trials', 'Trial Site Contacts', 'Country Coverage',
                    'GOOGLE MAPS SEARCH LOG', 'Candidate Review', 'Previous Research', 'Related Trial Leads'];
    $totalRows = 0;
    foreach ($worksheets as $wsName) {
      if (!$spreadsheet->getSheetByName($wsName)) continue;
      $rows = $spreadsheet->getSheetByName($wsName)->toArray(null, true, true, false);
      $header = $rows[0] ?? [];
      for ($i = 1, $n = count($rows); $i < $n; $i++) {
        $row = $rows[$i];
        if (!array_filter($row, fn($v) => $v !== null && $v !== '')) continue;
        $assoc = [];
        foreach ($header as $j => $h) {
          if ($h === null || $h === '') continue;
          $assoc[(string)$h] = $row[$j] ?? '';
        }
        $fp = md5(implode('|', $assoc));
        DB::pdo()->prepare(
          "INSERT INTO import_rows (batch_id, worksheet, excel_row, record_id, raw_json, fingerprint, processing_status) "
          . "VALUES (?, ?, ?, ?, ?, ?, 'pending')"
        )->execute([
          $batchId, $wsName, $i + 1,
          $assoc['Record ID'] ?? $assoc['record_id'] ?? $assoc['NCT ID'] ?? null,
          json_encode($assoc, JSON_UNESCAPED_UNICODE), $fp,
        ]);
        $totalRows++;
      }
    }
    DB::pdo()->prepare("UPDATE import_batches SET row_count=?, status='validated' WHERE id=?")
      ->execute([$totalRows, $batchId]);
    Auth::audit($userId, 'import_upload', 'import_batches', (string)$batchId, null, json_encode(['filename' => $originalName, 'rows' => $totalRows]));
    redirect('/admin/imports.php?flash=' . urlencode("Uploaded {$totalRows} rows across all worksheets. Pending processing."));
  } catch (\Throwable $e) {
    Auth::audit($userId, 'import_upload_failed', 'import_batches', (string)$batchId, null, json_encode(['error' => $e->getMessage()]));
    redirect('/admin/imports.php?tab=upload&flash=' . urlencode('PhpSpreadsheet could not read the file: ' . $e->getMessage()));
  }
}

// ---------- Fallback: show instruction page (no PHP Excel library) ----------
// Update batch to indicate manual processing required
try {
  DB::pdo()->prepare("UPDATE import_batches SET worksheet='manual_fallback', status='pending' WHERE id=?")
    ->execute([$batchId]);
} catch (\Throwable $e) {}

Auth::audit($userId, 'import_uploaded_pending_python', 'import_batches', (string)$batchId, null, json_encode(['filename' => $originalName, 'stored_as' => $safeName]));

$cms = new \RPBL\CMSLayout('Import — manual processing', 'imports', 'imports');
echo $cms->header();
?>
<div class="page-header"><h1>Your workbook has been queued</h1></div>

<div class="alert alert-info" role="status">
  <strong>File received:</strong> <?php echo e($originalName); ?> (<?php echo number_format(filesize($destPath)); ?> bytes).
  Saved as <code>/admin/uploads/<?php echo e($safeName); ?></code>.
</div>

<div class="card">
  <h2 style="margin-top:0">This Hostinger plan does not have an Excel reader installed in PHP</h2>
  <p class="text-muted">Don't worry — you don't need to write any code. The CMS ships with a small Python script (<code>scripts/build_data.py</code>) that reads the workbook, normalises everything and produces ready-to-import SQL. Here's the step-by-step process:</p>

  <h3>Option A — Run via Hostinger Terminal / SSH (recommended)</h3>
  <ol>
    <li>In hPanel, open <strong>Advanced → Terminal</strong> (or connect via SSH).</li>
    <li>Navigate to your project root:
      <pre class="code">cd ~/domains/<?php echo e($_SERVER['HTTP_HOST'] ?? 'rpbeyondlimits.example'); ?>/public_html</pre>
    </li>
    <li>Run the build script on the uploaded file:
      <pre class="code">python3 scripts/build_data.py admin/uploads/<?php echo e($safeName); ?></pre>
    </li>
    <li>This regenerates two files: <code>database/schema.sql</code> and <code>database/data.sql</code>.</li>
    <li>Open <strong>hPanel → Databases → phpMyAdmin</strong> → your <code><?php echo e(Config::DB_NAME); ?></code> database.</li>
    <li>Click the <strong>Import</strong> tab, choose <code>database/data.sql</code>, and click <strong>Go</strong>.</li>
    <li>Come back to <a href="/admin/imports.php">/admin/imports.php</a> — your batch (#<?php echo (int)$batchId; ?>) will now show as committed.</li>
  </ol>

  <h3>Option B — Run on your laptop and re-upload the SQL</h3>
  <ol>
    <li>Download <code>/admin/uploads/<?php echo e($safeName); ?></code> via <strong>hPanel → File Manager</strong>.</li>
    <li>Install Python 3.8+ and the dependencies:
      <pre class="code">pip install openpyxl</pre>
    </li>
    <li>Run the build script locally:
      <pre class="code">python3 scripts/build_data.py path/to/<?php echo e($safeName); ?></pre>
    </li>
    <li>Upload the resulting <code>database/data.sql</code> via phpMyAdmin (Import tab).</li>
  </ol>

  <h3>Need a quick PHP-only path? Install PhpSpreadsheet (advanced)</h3>
  <p>If your host allows Composer, you can install the Excel reader so future uploads are processed automatically:</p>
  <pre class="code">composer require phpoffice/phpspreadsheet</pre>
  <p>Then return here and re-upload — the workbook will be parsed inline.</p>
</div>

<p>
  <a class="btn btn-primary" href="/admin/imports.php">Back to import batches</a>
  <a class="btn btn-secondary" href="/admin/system.php">Check System Status</a>
</p>
<?php
echo $cms->footer();
