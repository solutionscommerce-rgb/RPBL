<?php
/** Admin API: lead_action — update related_trial_leads status via AJAX
 *  POST: { id, status, csrf }
 */
require __DIR__ . '/../includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;

if (!Auth::check()) json(['error' => 'unauthorized'], 401);
Auth::requireCsrf();
if (!Auth::can('trials.edit')) json(['error' => 'forbidden'], 403);

$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';
$valid = ['unreviewed','relevant','not_relevant','archived'];
if (!$id || !in_array($status, $valid, true)) json(['error' => 'invalid_input'], 422);

try {
    $before = DB::one("SELECT * FROM related_trial_leads WHERE id=?", [$id]);
    DB::pdo()->prepare("UPDATE related_trial_leads SET review_status=? WHERE id=?")->execute([$status, $id]);
    Auth::audit(Auth::user()['id'], 'lead_' . $status, 'related_trial_leads', (string)$id,
        $before ? json_encode(['review_status' => $before['review_status']]) : null,
        json_encode(['review_status' => $status]));
    json(['ok' => true, 'message' => "Lead moved to $status"]);
} catch (\Throwable $e) {
    json(['error' => 'server_error'], 500);
}
