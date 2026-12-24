<?php
/**
 * CMS — Taxonomy manager
 *
 * GET /admin/taxonomy.php?type=categories|provider_groups|provider_types|countries
 *
 * Inline add form + edit link per item. Used for dictionary tables
 * supporting directory_entries normalisation.
 *
 * Permission: directory.edit
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('directory.edit');

$types = [
  'categories'      => ['table' => 'categories',      'name' => 'Category',          'has_slug' => true,  'has_public' => true,  'has_sort' => true],
  'provider_groups' => ['table' => 'provider_groups', 'name' => 'Provider group',    'has_slug' => true,  'has_public' => false, 'has_sort' => false],
  'provider_types'  => ['table' => 'provider_types',  'name' => 'Provider type',     'has_slug' => true,  'has_public' => false, 'has_sort' => false],
  'countries'       => ['table' => 'countries',       'name' => 'Country',           'has_slug' => false, 'has_public' => false, 'has_sort' => false],
];
$type = $_GET['type'] ?? 'categories';
if (!isset($types[$type])) $type = 'categories';
$meta = $types[$type];
$table = $meta['table'];

$userId = (int)(Auth::user()['id'] ?? 0);
$errors = [];
$flash  = $_GET['flash'] ?? '';

function slugify(string $s): string {
  $s = strtolower(trim($s));
  $s = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $s);
  $s = preg_replace('/[\s_-]+/u', '-', $s);
  return trim($s, '-') ?: 'item';
}

// ---------- POST handler: inline add ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
  Auth::requireCsrf();
  $name = trim($_POST['name'] ?? '');
  $slug = trim($_POST['slug'] ?? '');
  $sort = (int)($_POST['sort_order'] ?? 0);
  $isPublic = isset($_POST['is_public']) ? 1 : 0;

  if ($name === '') $errors[] = 'Name is required.';
  if ($meta['has_slug'] && $slug === '') $slug = slugify($name);

  if (!$errors) {
    try {
      $cols = ['name'];
      $vals = [$name];
      if ($meta['has_slug'])   { $cols[] = 'slug';        $vals[] = $slug; }
      if ($meta['has_sort'])  { $cols[] = 'sort_order';  $vals[] = $sort; }
      if ($meta['has_public']){ $cols[] = 'is_public';   $vals[] = $isPublic; }
      $placeholders = implode(',', array_fill(0, count($cols), '?'));
      $colList = implode(',', $cols);
      DB::pdo()->prepare("INSERT INTO {$table} ($colList) VALUES ($placeholders)")->execute($vals);
      Auth::audit($userId, 'taxonomy_create', $table, (string)DB::pdo()->lastInsertId(), null, json_encode(compact('name','slug'), JSON_UNESCAPED_UNICODE));
      redirect('/admin/taxonomy.php?type=' . $type . '&flash=' . urlencode('Added.'));
    } catch (\Throwable $e) {
      $errors[] = 'Could not add. The name may already exist. ' . (getenv('RPBL_DEBUG') ? e($e->getMessage()) : '');
    }
  }
}

// ---------- Load list ----------
try {
  $orderBy = $meta['has_sort'] ? 'sort_order, name' : 'name';
  $rows = DB::all("SELECT * FROM {$table} ORDER BY {$orderBy}");
  // Usage counts
  if ($type === 'categories') {
    $usage = DB::pdo()->query("SELECT source_category AS k, COUNT(*) AS c FROM directory_entries WHERE source_category<>'' GROUP BY source_category")->fetchAll(\PDO::FETCH_KEY_PAIR);
  } elseif ($type === 'provider_groups') {
    $usage = DB::pdo()->query("SELECT provider_group AS k, COUNT(*) AS c FROM directory_entries WHERE provider_group<>'' GROUP BY provider_group")->fetchAll(\PDO::FETCH_KEY_PAIR);
  } elseif ($type === 'provider_types') {
    $usage = DB::pdo()->query("SELECT provider_type AS k, COUNT(*) AS c FROM directory_entries WHERE provider_type<>'' GROUP BY provider_type")->fetchAll(\PDO::FETCH_KEY_PAIR);
  } elseif ($type === 'countries') {
    $usage = DB::pdo()->query("SELECT country AS k, COUNT(*) AS c FROM directory_entries WHERE country<>'' GROUP BY country")->fetchAll(\PDO::FETCH_KEY_PAIR);
  } else $usage = [];
} catch (\Throwable $e) {
  $rows = []; $usage = [];
}

$cms = new CMSLayout('Taxonomy — ' . $meta['name'] . 's', 'directory', 'directory');
echo $cms->header();
?>
<div class="page-header">
  <h1>Taxonomy: <?php echo e($meta['name']); ?>s</h1>
</div>

<?php if ($flash): ?><div class="alert alert-success" role="status"><?php echo e($flash); ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert alert-error" role="alert"><strong>Please fix:</strong><ul style="margin:var(--sp-1) 0 0;padding-left:1.2em"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<nav class="tabs" aria-label="Taxonomy tabs">
  <?php foreach ($types as $t => $m): ?>
    <a href="/admin/taxonomy.php?type=<?php echo $t; ?>"<?php echo $type===$t?' class="active"':''; ?>><?php echo e($m['name']); ?>s</a>
  <?php endforeach; ?>
</nav>

<div class="card">
  <h2 style="margin-top:0">Add <?php echo strtolower(e($meta['name'])); ?></h2>
  <form method="post" class="toolbar" style="align-items:end">
    <input type="hidden" name="csrf" value="<?php echo Auth::csrfToken(); ?>">
    <input type="hidden" name="action" value="add">
    <div style="flex:1 1 240px;min-width:200px">
      <label for="name" style="font-size:0.85rem;font-weight:600;display:block;margin-bottom:var(--sp-1)">Name</label>
      <input id="name" name="name" required>
    </div>
    <?php if ($meta['has_slug']): ?>
      <div style="flex:0 1 180px">
        <label for="slug" style="font-size:0.85rem;font-weight:600;display:block;margin-bottom:var(--sp-1)">Slug</label>
        <input id="slug" name="slug" placeholder="auto">
      </div>
    <?php endif; ?>
    <?php if ($meta['has_sort']): ?>
      <div style="flex:0 1 120px">
        <label for="sort_order" style="font-size:0.85rem;font-weight:600;display:block;margin-bottom:var(--sp-1)">Sort</label>
        <input id="sort_order" name="sort_order" type="number" value="0">
      </div>
    <?php endif; ?>
    <?php if ($meta['has_public']): ?>
      <div style="flex:0 0 auto;padding-bottom:var(--sp-2)">
        <label style="font-weight:400;display:flex;align-items:center;gap:var(--sp-2)"><input type="checkbox" name="is_public" value="1" checked> Public</label>
      </div>
    <?php endif; ?>
    <button class="btn btn-primary" type="submit">+ Add</button>
  </form>
</div>

<div class="table-wrap">
  <table class="data">
    <thead><tr>
      <th>ID</th><th>Name</th>
      <?php if ($meta['has_slug']): ?><th>Slug</th><?php endif; ?>
      <?php if ($meta['has_sort']): ?><th>Sort</th><?php endif; ?>
      <?php if ($meta['has_public']): ?><th>Public</th><?php endif; ?>
      <th>In use</th><th>Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="num"><?php echo (int)$r['id']; ?></td>
        <td class="wrap"><?php echo e($r['name']); ?></td>
        <?php if ($meta['has_slug']): ?><td class="nowrap"><?php echo e($r['slug'] ?? ''); ?></td><?php endif; ?>
        <?php if ($meta['has_sort']): ?><td class="num"><?php echo (int)($r['sort_order'] ?? 0); ?></td><?php endif; ?>
        <?php if ($meta['has_public']): ?>
          <td><?php echo (int)($r['is_public'] ?? 0) ? '<span class="badge badge-success">yes</span>' : '<span class="badge badge-neutral">no</span>'; ?></td>
        <?php endif; ?>
        <td class="num"><?php echo number_format((int)($usage[$r['name']] ?? 0)); ?></td>
        <td class="nowrap">
          <button class="btn btn-sm btn-ghost" data-action="taxonomy_delete"
                  data-url="/admin/api/taxonomy_action.php?t=<?php echo $type; ?>&id=<?php echo (int)$r['id']; ?>"
                  data-confirm="Delete <?php echo e($r['name']); ?>? This cannot be undone.">Delete</button>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <tr><td colspan="6" class="text-center text-muted">No <?php echo e(strtolower($meta['name'])); ?>s yet.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<p class="text-muted" style="font-size:0.85rem;margin-top:var(--sp-3)">
  Rename and slug updates happen via direct SQL in phpMyAdmin for now. Bulk re-categorisation is on the roadmap.
</p>
<?php
echo $cms->footer();
