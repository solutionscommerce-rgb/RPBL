<?php
/**
 * /api/trials/NCT... — Public trial detail + linked sites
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
    $nct = trim($_GET['nct'] ?? '');
    if (!$nct) { http_response_code(404); header('Content-Type: application/json'); echo json_encode(['error' => 'not_found']); exit; }

    $trial = DB::one(
        "SELECT nct_id, overall_status, study_title, study_type, phase, lead_sponsor, conditions, "
        . "interventions, central_contact, public_email, public_phone, minimum_age, maximum_age, sex, "
        . "registry_update, registry_url, checked_date, eligibility_text "
        . "FROM clinical_trials WHERE nct_id = ? AND publication_status = 'published' LIMIT 1",
        [$nct]
    );
    if (!$trial) { http_response_code(404); header('Content-Type: application/json'); echo json_encode(['error' => 'not_found']); exit; }

    try { DB::pdo()->prepare("UPDATE clinical_trials SET view_count = view_count + 1 WHERE nct_id = ?")->execute([$nct]); } catch (\Throwable $e) {}

    $sites = DB::all(
        "SELECT region, country, country_normalized, facility, city, state_province, postcode, site_status, "
        . "contact_name, contact_email, contact_phone "
        . "FROM clinical_trial_sites WHERE nct_id = ? ORDER BY country, city",
        [$nct]
    );

    json(['trial' => $trial, 'sites' => $sites]);

} catch (\Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'server_error', 'message' => getenv('RPBL_DEBUG') ? $e->getMessage() : 'Server error.', 'diagnostic_url' => '/diagnostic.php']);
    exit;
}
