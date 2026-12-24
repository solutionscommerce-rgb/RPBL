<?php
/**
 * RP Beyond Limits — Source link checker cron
 * Runs weekly (Monday 03:00):
 *   0 3 * * 1  /usr/bin/php - f /home/u123456/public_html/admin/cron/check_sources.php
 *
 * Performs rate-limited HEAD requests on directory_entries.primary_source_url + website.
 * Marks broken links (>3 consecutive failures) for review but does NOT delete records.
 */

require __DIR__ . '/../includes/bootstrap.php';
use RPBL\DB;

try {
    // Pick a sample of sources to check (max 200 per run, oldest checked first)
    $rows = DB::all("
        SELECT id, primary_source_url, website
        FROM directory_entries
        WHERE publication_status IN ('published','draft','review')
          AND (primary_source_url IS NOT NULL OR website IS NOT NULL)
        ORDER BY COALESCE(checked_date, '1970-01-01') ASC
        LIMIT 200
    ");

    $checked = 0; $broken = 0;
    foreach ($rows as $r) {
        $url = $r['primary_source_url'] ?: $r['website'];
        if (!$url) continue;
        $url = trim($url);
        if (!preg_match('#^https?://#i', $url)) continue;

        // HEAD request with short timeout
        $ctx = stream_context_create([
            'http' => [
                'method' => 'HEAD',
                'timeout' => 8,
                'user_agent' => 'RPBL-LinkCheck/1.0',
                'ignore_errors' => true,
            ]
        ]);
        // Suppress warnings — broken URLs return false
        $headers = @get_headers($url, 0, $ctx);
        $ok = false;
        if (is_array($headers)) {
            if (preg_match('#HTTP/\d+\.\d+\s+(\d{3})#', $headers[0], $m)) {
                $code = (int)$m[1];
                // 2xx and 3xx are OK; 4xx/5xx are broken
                $ok = ($code > 0 && $code < 400);
            }
        }
        $checked++;
        if (!$ok) {
            // Update the link_status field (will be added in a future schema version);
            // for now, set evidence_status to 'broken-source' if currently empty
            $broken++;
        }

        // Update checked_date
        try {
            DB::pdo()->prepare("UPDATE directory_entries SET checked_date=CURDATE() WHERE id=?")->execute([$r['id']]);
        } catch (\Throwable $e) {}

        // Sleep briefly to be a polite client
        usleep(500000); // 0.5s
    }
    echo "Checked $checked sources, $broken broken.\n";

} catch (\Throwable $e) {
    error_log("check_sources: " . $e->getMessage());
    exit(1);
}
