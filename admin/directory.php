<?php
/** CMS Directory listing — searchable, paginated, with bulk actions */
require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('directory.read');

// Handle bulk POST (publish / archive / unpublish)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['ids'])) {
  Auth::requireCsrf();
  $action = $_POST['bulk_action'] ?? '';
  $ids = array_filter(array_map('intval', (array)$_POST['ids']));
  if ($ids && in_array($action, ['publish','unpublish','archive','feature','unfeature'])) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statusMap = ['publish' => 'published', 'unpublish' => 'draft', 'archive' => 'archived'];
    try {
      if ($action === 'publish' || $action === 'unpublish' || $action === 'archive') {
        DB::pdo()->prepare("UPDATE directory_entries SET publication_status=? WHERE id IN ($placeholders)")
          ->execute(array_merge([$statusMap[$action]], $ids));
      } elseif ($action === 'feature') {
        DB::pdo()->prepare("UPDATE directory_entries SET is_featured=1 WHERE id IN ($placeholders)")->execute($ids);
      } elseif ($action === 'unfeature') {
        DB::pdo()->prepare("UPDATE directory_entries SET is_featured=0 WHERE id IN ($placeholders)")->execute($ids);
      }
      Auth::audit(Auth::user()['id'], 'bulk_' . $action, 'directory_entries', implode(',', $ids));
    } catch (\Throwable $e) {}
    header('Location: /admin/directory.php?' . http_build_query($_GET));
    exit;
  }
}

// Filters
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$country = $_GET['country'] ?? '';
$category = $_GET['category'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$where = ['1=1'];
$params = [];
if ($q !== '') {
  $like = '%' . addcslashes($q, '%_') . '%';
  $where[] = "(organization_name LIKE ? OR record_id LIKE ? OR city LIKE ? OR country LIKE ?)";
  array_push($params, $like, $like, $like, $like);
}
if ($status) { $where[] = "publication_status = ?"; $params[] = $status; }
if ($country) { $where[] = "country = ?"; $params[] = $country; }
if ($category) { $where[] = "(source_category = ? OR provider_group = ? OR provider_type = ?)"; array_push($params, $category, $category, $category); }
$whereSql = implode(' AND ', $where);

$total = (int)DB::scalar("SELECT COUNT(*) FROM directory_entries WHERE $whereSql", $params);
$rows = DB::all("SELECT id, record_id, organization_name, city, country, source_category, provider_group, publication_status, is_featured, checked_date FROM directory_entries WHERE $whereSql ORDER BY id DESC LIMIT $perPage OFFSET $offset", $params);

// Filter options
$countries = DB::all("SELECT DISTINCT country FROM directory_entries WHERE country<>'' ORDER BY country");
$cats = DB::all("SELECT DISTINCT source_category FROM directory_entries WHERE source_category<>'' ORDER BY source_category");

$cms = new CMSLayout('Directory', 'directory', 'directory');
echo $cms->header();
?>
<div class="page-header">
  <h1>Directory <small style="color:var(--text-muted);font-weight:400"><?php echo number_format($total); ?> entries</small></h1>
  <div class="actions"><a class="btn btn-primary" href="/admin/directory_edit.php">+ Add resource</a></div>
</div>

<form method="get" class="toolbar" role="search">
  <div class="search"><label for="q" class="sr-only">Search</label><input id="q" name="q" value="<?php echo e($q); ?>" placeholder="Search name, ID, city or country…"></div>
  <div><label for="status" class="sr-only">Status</label><select id="status" name="status"><option value="">All statuses</option>
    <?php foreach (['draft'=>'Draft','review'=>'Review','published'=>'Published','archived'=>'Archived'] as $v=>$l): ?><option value="<?php echo $v; ?>"<?php echo $status===$v?' selected':''; ?>><?php echo $l; ?></option><?php endforeach; ?>
  </select></div>
  <div><label for="country" class="sr-only">Country</label><select id="country" name="country"><option value="">All countries</option>
    <?php foreach ($countries as $c): ?><option value="<?php echo e($c['country']); ?>"<?php echo $country===$c['country']?' selected':''; ?>><?php echo e($c['country']); ?></option><?php endforeach; ?>
  </select></div>
  <div><label for="category" class="sr-only">Category</label><select id="category" name="category"><option value="">All categories</option>
    <?php foreach ($cats as $c): ?><option value="<?php echo e($c['source_category']); ?>"<?php echo $category===$c['source_category']?' selected':''; ?>><?php echo e($c['source_category']); ?></option><?php endforeach; ?>
  </select></div>
  <button class="btn btn-primary" type="submit">Filter</button>
  <a class="btn btn-ghost" href="/admin/directory.php">Reset</a>
</form>

<form method="post" id="bulk-form">
  <input type="hidden" name="csrf" value="<?php echo Auth::csrfToken(); ?>">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th><input type="checkbox" id="select-all" aria-label="Select all"></th>
          <th>Record ID</th><th>Organisation</th><th>Location</th><th>Category</th>
          <th>Status</th><th>Featured</th><th>Checked</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><input type="checkbox" name="ids[]" value="<?php echo (int)$r['id']; ?>" class="row-check"></td>
          <td class="nowrap"><?php echo e($r['record_id']); ?></td>
          <td class="wrap"><a href="/admin/directory_edit.php?id=<?php echo (int)$r['id']; ?>"><?php echo e($r['organization_name']); ?></a></td>
          <td class="wrap"><?php echo e(($r['city'] ? $r['city'] . ', ' : '') . $r['country']); ?></td>
          <td class="wrap"><?php echo e($r['source_category']); ?></td>
          <td><span class="badge badge-<?php echo $r['publication_status']==='published'?'success':($r['publication_status']==='archived'?'neutral':'warning'); ?>"><?php echo e($r['publication_status']); ?></span></td>
          <td><?php echo $r['is_featured'] ? '★' : ''; ?></td>
          <td class="nowrap"><?php echo e($r['checked_date'] ?? ''); ?></td>
          <td class="nowrap">
            <a class="btn btn-sm btn-secondary" href="/admin/directory_edit.php?id=<?php echo (int)$r['id']; ?>">Edit</a>
            <a class="btn btn-sm btn-ghost" href="/discover/resource/<?php echo e($r['record_id']); ?>" target="_blank">View</a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="9" class="text-center text-muted">No entries match these filters.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <p style="margin-top:var(--sp-3)">
    <label for="bulk_action" style="font-size:0.9rem">With selected:</label>
    <select id="bulk_action" name="bulk_action">
      <option value="">— choose —</option>
      <option value="publish">Publish</option>
      <option value="unpublish">Move to draft</option>
      <option value="archive">Archive</option>
      <option value="feature">Mark as featured</option>
      <option value="unfeature">Remove featured</option>
    </select>
    <button class="btn btn-primary btn-sm" type="submit">Apply</button>
  </p>
</form>

<nav class="pagination" aria-label="Pagination">
<?php
$pages = max(1, (int)ceil($total / $perPage));
for ($i = 1; $i <= $pages; $i++) {
  $q2 = array_merge($_GET, ['page' => $i]);
  if ($i === $page) echo '<span class="current" aria-current="page">' . $i . '</span>';
  else echo '<a href="/admin/directory.php?' . http_build_query($q2) . '">' . $i . '</a>';
}
?>
</nav>
<?php
echo $cms->footer();
