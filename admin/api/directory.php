<?php
/**
 * /api/directory — Public directory search/listing
 *
 * GET params:
 *   q         — full-text search query
 *   country   — country filter
 *   category  — source_category / provider_group / provider_type / maps_category filter
 *   region    — region filter (optional)
 *   page      — page number (default 1)
 *   per_page  — items per page (default 12, max 60)
 *   sort      — optional: 'name' (default) or 'country'
 *
 * Returns: { items: [...], total, page, per_page, pages }
 *          OR { error: 'db_not_ready', ... } with HTTP 503 if DB not configured
 */

require __DIR__ . '/../includes/bootstrap.php';

use RPBL\DB;



try {
    // Pre-flight: is DB ready?
    if (!DB::isReady()) {
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('Retry-After: 3600');
        echo json_encode([
            'error'          => 'db_not_ready',
            'message'        => 'The directory is not yet available. Please complete installation.',
            'diagnostic_url' => '/diagnostic.php',
        ]);
        exit;
    }

    $q       = trim($_GET['q'] ?? '');
    $country  = trim($_GET['country'] ?? '');
    $category = trim($_GET['category'] ?? '');
    $region   = trim($_GET['region'] ?? '');
    $page     = max(1, (int)($_GET['page'] ?? 1));
    $perPage  = min(60, max(1, (int)($_GET['per_page'] ?? 12)));
    $offset   = ($page - 1) * $perPage;

    // ---------- Build base WHERE (without search) ----------
    $baseWhere  = ["publication_status = 'published'"];
    $baseParams = [];

    if ($country !== '') {
        $baseWhere[]  = "(country = ? OR country_normalized = ?)";
        $baseParams[] = $country;
        $baseParams[] = $country;
    }
    if ($category !== '') {
        $baseWhere[]  = "(source_category = ? OR provider_group = ? OR provider_type = ? OR maps_category = ?)";
        array_push($baseParams, $category, $category, $category, $category);
    }
    if ($region !== '') {
        $baseWhere[]  = "region = ?";
        $baseParams[] = $region;
    }

    // ---------- Add search clause ----------
    $where  = $baseWhere;
    $params = $baseParams;
    $useFulltext = false;

    if ($q !== '') {
        $likeQ = '%' . addcslashes($q, '%_') . '%';

        // Try FULLTEXT first; fall back to LIKE if the index doesn't exist
        try {
            // Probe: execute a cheap COUNT with MATCH to test index availability
            $testSql = "SELECT 1 FROM directory_entries
                        WHERE MATCH(organization_name, services, rp_relevance, accessibility, service_area, city, country, public_address)
                              AGAINST (? IN BOOLEAN MODE) LIMIT 1";
            DB::scalar($testSql, [$q]);
            $useFulltext = true;
        } catch (\Throwable $_ft) {
            $useFulltext = false;
        }

        if ($useFulltext) {
            $where[]  = "MATCH(organization_name, services, rp_relevance, accessibility, service_area, city, country, public_address)
                         AGAINST (? IN BOOLEAN MODE)";
            $params[] = $q . '*'; // wildcard for partial matching
        } else {
            // Pure LIKE fallback — always works
            $where[]  = "(organization_name LIKE ? OR services LIKE ? OR rp_relevance LIKE ?
                          OR city LIKE ? OR country LIKE ? OR public_address LIKE ?)";
            array_push($params, $likeQ, $likeQ, $likeQ, $likeQ, $likeQ, $likeQ);
        }
    }

    $whereSql = implode(' AND ', $where);

    // ---------- COUNT ----------
    $total = (int)DB::scalar("SELECT COUNT(*) FROM directory_entries WHERE $whereSql", $params);

    // ---------- SELECT ----------
    $selectCols = "id, record_id, slug, organization_name, parent_organization, branch_location,
                   city, country, source_category, provider_group, provider_type, services, rp_relevance,
                   public_email, public_phone, public_phone_normalized, public_whatsapp, public_address, postcode,
                   website, appointment_url, google_maps_url, accessibility, service_area, checked_date";

    $orderBy = "ORDER BY is_featured DESC, organization_name ASC";
    $selectParams = $params;

    if ($q !== '' && !$useFulltext) {
        // Boost exact prefix matches to top for LIKE mode
        $orderBy = "ORDER BY CASE WHEN organization_name LIKE ? THEN 0 ELSE 1 END, organization_name ASC";
        $selectParams[] = strtolower($q) . '%';
    } elseif ($q !== '' && $useFulltext) {
        // FULLTEXT relevance order — no extra ORDER BY needed (relevance is implicit)
        $orderBy = "ORDER BY is_featured DESC, organization_name ASC";
    }

    $sql = "SELECT $selectCols FROM directory_entries WHERE $whereSql $orderBy LIMIT $perPage OFFSET $offset";
    $items = DB::all($sql, $selectParams);

    $out = [];
    foreach ($items as $row) {
        $out[] = [
            'id'                    => (int)$row['id'],
            'slug'                  => $row['slug'],
            'organization_name'     => $row['organization_name'],
            'parent_organization'   => $row['parent_organization'],
            'branch_location'       => $row['branch_location'],
            'city'                  => $row['city'],
            'country'               => $row['country'],
            'source_category'       => $row['source_category'],
            'provider_group'        => $row['provider_group'],
            'provider_type'         => $row['provider_type'],
            'services'              => $row['services'],
            'rp_relevance'          => $row['rp_relevance'],
            'public_email'          => $row['public_email'],
            'public_phone'          => $row['public_phone'],
            'public_phone_normalized'=> $row['public_phone_normalized'],
            'public_whatsapp'       => $row['public_whatsapp'],
            'public_address'        => $row['public_address'],
            'postcode'              => $row['postcode'],
            'website'               => $row['website'],
            'appointment_url'       => $row['appointment_url'],
            'google_maps_url'       => $row['google_maps_url'],
            'accessibility'         => $row['accessibility'],
            'service_area'          => $row['service_area'],
            'checked_date'          => $row['checked_date'],
        ];
    }

    // Search analytics (privacy-conscious, best-effort)
    if ($q !== '') {
        try {
            $sessionKey = $_SERVER['HTTP_X_SESSION'] ?? substr($_COOKIE['rpbbl_session'] ?? '', 0, 32);
            DB::pdo()->prepare(
                "INSERT INTO search_analytics (query, result_count, country_filter, category_filter, session_key) VALUES (?, ?, ?, ?, ?)"
            )->execute([$q, $total, $country, $category, $sessionKey ?: null]);
        } catch (\Throwable $e) { /* non-fatal */ }
    }

    json([
        'items'    => $out,
        'total'    => $total,
        'page'     => $page,
        'per_page' => $perPage,
        'pages'    => $total > 0 ? (int)ceil($total / $perPage) : 0,
    ]);

} catch (\Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $msg = getenv('RPBL_DEBUG') ? $e->getMessage() : 'A server error occurred. Visit /diagnostic.php to debug.';
    if (getenv('RPBL_DEBUG')) {
        echo json_encode([
            'error'   => 'server_error',
            'message' => $e->getMessage(),
            'file'    => $e->getFile() . ':' . $e->getLine(),
            'trace'   => $e->getTraceAsString(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    } else {
        $msg = 'A server error occurred. Visit /diagnostic.php to debug.';
        if (strpos($e->getMessage(), 'DB_NOT_CONFIGURED') === 0) {
            http_response_code(503);
            echo json_encode(['error' => 'db_not_configured', 'message' => $msg, 'diagnostic_url' => '/diagnostic.php']);
        } elseif (strpos($e->getMessage(), 'DB_CONNECTION_FAILED') === 0) {
            http_response_code(503);
            echo json_encode(['error' => 'db_connection_failed', 'message' => $msg, 'diagnostic_url' => '/diagnostic.php']);
        } else {
            echo json_encode(['error' => 'server_error', 'message' => $msg, 'diagnostic_url' => '/diagnostic.php']);
        }
    }
    exit;
}
