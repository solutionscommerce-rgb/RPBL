<?php
require __DIR__ . '/admin/includes/bootstrap.php';
use RPBL\DB;

header('Content-Type: application/json; charset=utf-8');

error_reporting(E_ALL);
ini_set('display_errors', '1');

$out = [];
try {
    $q = '';
    $country = '';
    $category = '';
    $region = '';
    $page = 1;
    $perPage = 12;
    $offset = 0;

    $baseWhere = ["publication_status = 'published'"];
    $baseParams = [];
    
    $where = $baseWhere;
    $params = $baseParams;
    
    $whereSql = implode(' AND ', $where);
    $total = (int)DB::scalar("SELECT COUNT(*) FROM directory_entries WHERE $whereSql", $params);
    $out['total'] = $total;

    $selectCols = "id, record_id, slug, organization_name, parent_organization, branch_location,
                   city, country, source_category, provider_group, provider_type, services, rp_relevance,
                   public_email, public_phone, public_phone_normalized, public_whatsapp, public_address, postcode,
                   website, appointment_url, google_maps_url, accessibility, service_area, checked_date";

    $orderBy = "ORDER BY is_featured DESC, organization_name ASC";
    $sql = "SELECT $selectCols FROM directory_entries WHERE $whereSql $orderBy LIMIT $perPage OFFSET $offset";
    
    $items = DB::all($sql, $params);
    $out['items_count'] = count($items);
    
    $mapped = [];
    foreach ($items as $row) {
        $mapped[] = [
            'id' => (int)$row['id'],
            'slug' => $row['slug'],
            'organization_name' => $row['organization_name'],
            'country' => $row['country'],
        ];
    }
    $out['mapped_count'] = count($mapped);
    $out['success'] = true;
    
} catch (\Throwable $e) {
    $out['success'] = false;
    $out['error_msg'] = $e->getMessage();
    $out['error_file'] = $e->getFile() . ':' . $e->getLine();
    $out['error_trace'] = $e->getTraceAsString();
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
