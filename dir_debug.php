<?php
putenv("RPBL_DEBUG=1");
error_reporting(E_ALL);
ini_set("display_errors", "1");
require __DIR__ . "/admin/includes/bootstrap.php";
use RPBL\DB;
header("Content-Type: application/json; charset=utf-8");
$out = [];
try {
    $selectCols = "id, record_id, slug, organization_name, parent_organization, branch_location, city, country, source_category, provider_group, provider_type, services, rp_relevance, public_email, public_phone, public_phone_normalized, public_whatsapp, public_address, postcode, website, appointment_url, google_maps_url, accessibility, service_area, checked_date";
    $sql = "SELECT $selectCols FROM directory_entries WHERE publication_status = ? ORDER BY is_featured DESC, organization_name ASC LIMIT 2 OFFSET 0";
    $rows = DB::all($sql, ["published"]);
    $out["select_ok"] = count($rows);
    $out["first_keys"] = $rows ? array_keys($rows[0]) : [];
} catch (\Throwable $e) { $out["select_error"] = $e->getMessage(); }
try {
    $out["db_ready"] = DB::isReady();
} catch (\Throwable $e) { $out["db_ready_error"] = $e->getMessage(); }
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
