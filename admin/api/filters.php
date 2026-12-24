<?php
/**
 * /api/filters — Returns taxonomy values for the directory filter UI
 */

require __DIR__ . '/../includes/bootstrap.php';

use RPBL\DB;

try {
    if (!DB::isReady()) {
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'db_not_ready', 'message' => 'Not yet configured. See /diagnostic.php', 'diagnostic_url' => '/diagnostic.php', 'countries' => [], 'categories' => [], 'provider_types' => [], 'provider_groups' => [], 'regions' => []]);
        exit;
    }
    $countries = DB::all("SELECT country AS name, COUNT(*) AS n FROM directory_entries WHERE publication_status='published' AND country <> '' GROUP BY country ORDER BY country ASC");
    $categories = DB::all("SELECT source_category AS name, COUNT(*) AS n FROM directory_entries WHERE publication_status='published' AND source_category <> '' GROUP BY source_category ORDER BY source_category ASC");
    $providerTypes = DB::all("SELECT provider_type AS name, COUNT(*) AS n FROM directory_entries WHERE publication_status='published' AND provider_type <> '' GROUP BY provider_type ORDER BY provider_type ASC");
    $providerGroups = DB::all("SELECT provider_group AS name, COUNT(*) AS n FROM directory_entries WHERE publication_status='published' AND provider_group <> '' GROUP BY provider_group ORDER BY provider_group ASC");
    $regions = DB::all("SELECT region AS name, COUNT(*) AS n FROM directory_entries WHERE publication_status='published' AND region <> '' GROUP BY region ORDER BY region ASC");

    json([
        'countries' => $countries,
        'categories' => $categories,
        'provider_types' => $providerTypes,
        'provider_groups' => $providerGroups,
        'regions' => $regions,
    ]);
} catch (\Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'server_error', 'message' => getenv('RPBL_DEBUG') ? $e->getMessage() : 'Server error.', 'diagnostic_url' => '/diagnostic.php']);
    exit;
}
