<?php
/** Admin API: candidate_action — update candidate_review status via AJAX
 *  POST: { id, status, csrf }
 *  Returns: { ok: true }
 */
require __DIR__ . '/../includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;

if (!Auth::check()) json(['error' => 'unauthorized'], 401);
Auth::requireCsrf();
if (!Auth::can('directory.edit')) json(['error' => 'forbidden'], 403);

$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';
$valid = ['unresolved','investigating','approved','added','rejected','archived'];
if (!$id || !in_array($status, $valid, true)) json(['error' => 'invalid_input'], 422);

try {
    $before = DB::one("SELECT * FROM candidate_review WHERE id=?", [$id]);
    DB::pdo()->prepare("UPDATE candidate_review SET current_status=? WHERE id=?")->execute([$status, $id]);
    Auth::audit(Auth::user()['id'], 'candidate_' . $status, 'candidate_review', (string)$id,
        $before ? json_encode(['current_status' => $before['current_status']]) : null,
        json_encode(['current_status' => $status]));
    json(['ok' => true, 'message' => "Candidate moved to $status"]);
} catch (\Throwable $e) {
    json(['error' => 'server_error'], 500);
}
