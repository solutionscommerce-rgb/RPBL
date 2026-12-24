<?php
/**
 * /api/trials — Public clinical trials list
 */

require __DIR__ . '/../includes/bootstrap.php';

use RPBL\DB;

try {
    if (!DB::isReady()) {
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'db_not_ready', 'message' => 'Not yet configured. See /diagnostic.php', 'diagnostic_url' => '/diagnostic.php']);
        exit;
    }
    $q = trim($_GET['q'] ?? '');
    $status = trim($_GET['status'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(60, max(1, (int)($_GET['per_page'] ?? 12)));
    $offset = ($page - 1) * $perPage;

    $where = ["publication_status = 'published'"];
    $params = [];
    if ($q !== '') {
        $likeQ = '%' . addcslashes($q, '%_') . '%';
        $where[] = "(MATCH(study_title, conditions, interventions, lead_sponsor) AGAINST (? IN NATURAL LANGUAGE MODE)
                     OR nct_id LIKE ? OR lead_sponsor LIKE ?)";
        array_push($params, $q, $likeQ, $likeQ);
    }
    if ($status !== '') {
        $where[] = "overall_status = ?";
        $params[] = $status;
    }
    $whereSql = implode(' AND ', $where);
    $total = (int)DB::scalar("SELECT COUNT(*) FROM clinical_trials WHERE $whereSql", $params);

    $sql = "SELECT nct_id, overall_status, study_title, study_type, phase, lead_sponsor, "
         . "conditions, interventions, minimum_age, maximum_age, sex, registry_update, registry_url, checked_date "
         . "FROM clinical_trials WHERE $whereSql "
         . "ORDER BY CASE WHEN overall_status='RECRUITING' THEN 0 ELSE 1 END, nct_id ASC "
         . "LIMIT $perPage OFFSET $offset";

    $items = DB::all($sql, $params);

    json([
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'pages' => $total > 0 ? (int)ceil($total / $perPage) : 0,
    ]);

} catch (\Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    $msg = getenv('RPBL_DEBUG') ? $e->getMessage() : 'Server error.';
    echo json_encode(['error' => 'server_error', 'message' => $msg, 'diagnostic_url' => '/diagnostic.php']);
    exit;
}
