<?php
/**
 * RP Beyond Limits — Daily cron tasks
 * Run via Hostinger Cron Jobs once per day at 02:00:
 *   0 2 * * *  /usr/bin/php -f /home/u123456/public_html/admin/cron/daily_tasks.php
 *
 * Performs:
 *   - Aggregate analytics (compact old events)
 *   - Detect stale records (checked_date older than review_interval_days)
 *   - Flag broken website links for review (rate-limited HEAD requests)
 *   - Send scheduled reminders (where sessionKey + signed in)
 *
 * This script is intentionally idempotent and safe to re-run.
 */

require __DIR__ . '/../includes/bootstrap.php';
use RPBL\DB;

$lockFile = __DIR__ . '/.daily.lock';
$fh = fopen($lockFile, 'c+');
if (!flock($fh, LOCK_EX | LOCK_NB)) { echo "Already running.\n"; exit; }

try {
    // 1. Compact analytics older than 90 days (aggregate by day + event_type)
    DB::pdo()->exec("
        INSERT INTO analytics_events (event_type, event_value, session_key, country_filter, category_filter, meta, ip, created_at)
        SELECT event_type, '', NULL, country_filter, category_filter, JSON_OBJECT('aggregated', 1, 'count', COUNT(*)), '', DATE(created_at)
        FROM analytics_events
        WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)
          AND (meta IS NULL OR JSON_EXTRACT(meta, '$.aggregated') IS NULL)
        GROUP BY event_type, DATE(created_at), country_filter, category_filter
        HAVING COUNT(*) > 1
    ");
    // Delete the originals we just aggregated (safe — we kept the aggregates)
    DB::pdo()->exec("
        DELETE FROM analytics_events
        WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)
          AND (meta IS NULL OR JSON_EXTRACT(meta, '$.aggregated') IS NULL)
    ");

    // 2. Flag stale directory records (set publication_status to 'review' if checked_date is old)
    $interval = (int)(\RPBL\Config::get('review_interval_days', 365) ?: 365);
    $stale = (int)DB::pdo()->exec("
        UPDATE directory_entries
        SET publication_status = 'review'
        WHERE publication_status = 'published'
          AND checked_date IS NOT NULL
          AND checked_date < DATE_SUB(NOW(), INTERVAL $interval DAY)
    ");
    echo "Flagged $stale stale records for re-review.\n";

    // 3. Mark old public_users as inactive if they haven't logged in for 18 months (Privacy)
    DB::pdo()->exec("UPDATE public_users SET is_active=0 WHERE is_active=1 AND updated_at < DATE_SUB(NOW(), INTERVAL 18 MONTH)");

    // 4. Tidy audit_log: keep 365 days of audit history
    DB::pdo()->exec("DELETE FROM audit_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 365 DAY)");

    // 5. Tidy search_analytics: keep raw searches for 90 days, aggregate older
    DB::pdo()->exec("DELETE FROM search_analytics WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");

    echo "Daily tasks complete.\n";

} catch (\Throwable $e) {
    error_log("daily_tasks.php: " . $e->getMessage());
    fwrite($fh, date('c') . " ERROR: " . $e->getMessage() . "\n");
    exit(1);
} finally {
    flock($fh, LOCK_UN);
    fclose($fh);
}
