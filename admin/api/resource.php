<?php
/**
 * /api/resource/SLUG — Public directory resource detail
 * Always returns JSON (never silent 500).
 */

require __DIR__ . '/../includes/bootstrap.php';

use RPBL\DB;

function fail(string $code, int $status, string $msg = ''): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['error' => $code, 'message' => $msg ?: 'Not found.', 'diagnostic_url' => '/diagnostic.php']);
    exit;
}

try {
    if (!DB::isReady()) {
        fail('db_not_ready', 503, 'The directory is not yet available. Visit /diagnostic.php to complete installation.');
    }
    $slug = trim($_GET['slug'] ?? '');
    if ($slug === '') fail('not_found', 404, 'Missing resource slug.');

    $row = DB::one(
        "SELECT id, record_id, slug, region, country, country_normalized, state_province, city, "
        . "parent_organization, branch_location, organization_name, provider_group, source_category, "
        . "provider_type, maps_category, rp_relevance, services, public_email, public_phone, "
        . "public_phone_normalized, public_whatsapp, public_address, postcode, website, appointment_url, "
        . "google_maps_url, hours, accessibility, service_area, profile_status, rating, review_count, "
        . "verification_source, primary_source_url, evidence_status, confidence, checked_date, "
        . "evidence_notes, record_origin "
        . "FROM directory_entries WHERE slug = ? AND publication_status = 'published' LIMIT 1",
        [$slug]
    );
    if (!$row) {
        $row = DB::one(
            "SELECT id, record_id, slug, region, country, country_normalized, state_province, city, "
            . "parent_organization, branch_location, organization_name, provider_group, source_category, "
            . "provider_type, maps_category, rp_relevance, services, public_email, public_phone, "
            . "public_phone_normalized, public_whatsapp, public_address, postcode, website, appointment_url, "
            . "google_maps_url, hours, accessibility, service_area, profile_status, rating, review_count, "
            . "verification_source, primary_source_url, evidence_status, confidence, checked_date, "
            . "evidence_notes, record_origin "
            . "FROM directory_entries WHERE record_id = ? AND publication_status = 'published' LIMIT 1",
            [$slug]
        );
    }
    if (!$row) fail('not_found', 404, 'Resource not found. It may have been archived.');

    try { DB::pdo()->prepare("UPDATE directory_entries SET view_count = view_count + 1 WHERE id = ?")->execute([$row['id']]); } catch (\Throwable $e) {}

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;

} catch (\Throwable $e) {
    $msg = getenv('RPBL_DEBUG') ? $e->getMessage() : 'Server error.';
    if (strpos($e->getMessage(), 'DB_NOT_CONFIGURED') === 0) fail('db_not_configured', 503, $msg);
    if (strpos($e->getMessage(), 'DB_CONNECTION_FAILED') === 0) fail('db_connection_failed', 503, $msg);
    fail('server_error', 500, $msg);
}
