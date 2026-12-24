<?php
/**
 * /api/saved — Saved resources for current session/user
 */

require __DIR__ . '/../includes/bootstrap.php';

use RPBL\DB;

try {
    $sessionKey = $_COOKIE['rpbbl_session'] ?? null;
    $items = [];
    if ($sessionKey && DB::isReady()) {
        try {
            $rows = DB::all(
                "SELECT sr.id, sr.entry_id, de.slug, de.organization_name
                 FROM saved_resources sr
                 LEFT JOIN directory_entries de ON sr.entry_id = de.id
                 WHERE sr.session_key = ?
                 ORDER BY sr.saved_at DESC LIMIT 100",
                [$sessionKey]
            );
            foreach ($rows as $r) {
                if ($r['slug']) {
                    $items[] = [
                        'id' => (int)$r['entry_id'],
                        'title' => $r['organization_name'],
                        'url' => '/discover/resource/' . $r['slug'],
                    ];
                }
            }
        } catch (\Throwable $e) {}
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['items' => $items]);
} catch (\Throwable $e) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['items' => []]);
}
