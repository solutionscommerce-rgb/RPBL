<?php
/**
 * /api/analytics — Public analytics beacon
 * POST: { event_type, event_value, session_key, country_filter, category_filter, meta }
 *
 * Never logs: OCR text, camera content, personal notes, user IDs unless signed in.
 */

require __DIR__ . '/../includes/bootstrap.php';

use RPBL\DB;

try {
    // Accept JSON body OR form post
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;

    $type = trim($data['event_type'] ?? '');
    $value = trim($data['event_value'] ?? '');
    $sessionKey = substr(trim($data['session_key'] ?? ''), 0, 64);
    $countryFilter = trim($data['country_filter'] ?? '');
    $categoryFilter = trim($data['category_filter'] ?? '');
    $meta = $data['meta'] ?? [];

    // Whitelist event types
    $allowed = ['page_view','directory_search','trial_search','resource_view','trial_view',
                'website_click','phone_click','email_click','whatsapp_click','maps_click',
                'appointment_click','save_click','outbound_click','video_view','article_view'];
    if (!in_array($type, $allowed, true)) {
        json(['ok' => false], 400);
    }

    // Strip meta to whitelist (privacy)
    $metaOut = [];
    foreach (['result_count','country_filter','category_filter','slug','nct_id'] as $k) {
        if (isset($meta[$k])) $metaOut[$k] = substr((string)$meta[$k], 0, 200);
    }

    DB::pdo()->prepare(
        "INSERT INTO analytics_events (event_type, event_value, session_key, country_filter, category_filter, meta, ip) "
        . "VALUES (?, ?, ?, ?, ?, ?, ?)"
    )->execute([
        $type, substr($value, 0, 255), $sessionKey ?: null,
        $countryFilter ?: null, $categoryFilter ?: null,
        json_encode($metaOut, JSON_UNESCAPED_UNICODE) ?: null,
        $_SERVER['REMOTE_ADDR'] ?? null
    ]);

    json(['ok' => true]);

} catch (\Throwable $e) {
    // Analytics should never break the user experience
    json(['ok' => false], 500);
}
