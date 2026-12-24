<?php
/** Admin API: taxonomy_action — add/edit/delete taxonomy items
 *  POST: { type, action, id?, name, slug?, csrf }
 *  Types: categories, provider_groups, provider_types, countries
 */
require __DIR__ . '/../includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;

if (!Auth::check()) json(['error' => 'unauthorized'], 401);
Auth::requireCsrf();
if (!Auth::can('directory.edit')) json(['error' => 'forbidden'], 403);

$type = $_POST['type'] ?? '';
$action = $_POST['action'] ?? '';
$name = trim($_POST['name'] ?? '');
$slug = trim($_POST['slug'] ?? '');
$id = (int)($_POST['id'] ?? 0);

$allowed = ['categories', 'provider_groups', 'provider_types', 'countries'];
if (!in_array($type, $allowed, true)) json(['error' => 'invalid_type'], 422);
if (!in_array($action, ['add', 'update', 'delete'], true)) json(['error' => 'invalid_action'], 422);
if ($action === 'add' && $name === '') json(['error' => 'name_required'], 422);
if (($action === 'update' || $action === 'delete') && !$id) json(['error' => 'id_required'], 422);

// Generate slug if missing
if ($name && !$slug) {
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
    $slug = trim($slug, '-');
}
if ($name && $slug && mb_strlen($slug) > 190) $slug = substr($slug, 0, 190);

try {
    if ($action === 'add') {
        if ($type === 'countries') {
            DB::pdo()->prepare("INSERT INTO countries (name) VALUES (?) ON DUPLICATE KEY UPDATE name=VALUES(name)")->execute([$name]);
        } else {
            DB::pdo()->prepare("INSERT INTO $type (name, slug) VALUES (?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name), slug=VALUES(slug)")->execute([$name, $slug]);
        }
        Auth::audit(Auth::user()['id'], 'taxonomy_add', $type, $name);
    } elseif ($action === 'update') {
        if ($type === 'countries') {
            DB::pdo()->prepare("UPDATE countries SET name=? WHERE id=?")->execute([$name, $id]);
        } else {
            DB::pdo()->prepare("UPDATE $type SET name=?, slug=? WHERE id=?")->execute([$name, $slug, $id]);
        }
        Auth::audit(Auth::user()['id'], 'taxonomy_update', $type, (string)$id);
    } elseif ($action === 'delete') {
        DB::pdo()->prepare("DELETE FROM $type WHERE id=?")->execute([$id]);
        Auth::audit(Auth::user()['id'], 'taxonomy_delete', $type, (string)$id);
    }
    json(['ok' => true]);
} catch (\Throwable $e) {
    json(['error' => 'server_error', 'message' => $e->getMessage()], 500);
}
