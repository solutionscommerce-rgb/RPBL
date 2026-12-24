<?php
/**
 * CMS — Content manager (list view for articles, videos, FAQs, pages, announcements)
 *
 * GET /admin/content.php                — defaults to articles
 * GET /admin/content.php?type=videos    — switch to videos tab
 *
 * Permission: content.read
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('content.read');

$types = ['articles','videos','faqs','pages','announcements'];
$type = $_GET['type'] ?? 'articles';
if (!in_array($type, $types, true)) $type = 'articles';

$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

try {
  $where = ['1=1'];
  $params = [];
  if ($q !== '') {
    $like = '%' . addcslashes($q, '%_') . '%';
    switch ($type) {
      case 'articles':
        $where[] = "(title LIKE ? OR summary LIKE ?)"; array_push($params, $like, $like); break;
      case 'videos':
        $where[] = "(title LIKE ? OR description LIKE ? OR playlist LIKE ?)"; array_push($params, $like, $like, $like); break;
      case 'faqs':
        $where[] = "(question LIKE ? OR answer LIKE ?)"; array_push($params, $like, $like); break;
      case 'pages':
        $where[] = "(title LIKE ? OR body LIKE ?)"; array_push($params, $like, $like); break;
      case 'announcements':
        $where[] = "(message LIKE ?)"; $params[] = $like; break;
    }
  }
  $whereSql = implode(' AND ', $where);

  switch ($type) {
    case 'articles':
      $total = (int)DB::scalar("SELECT COUNT(*) FROM articles WHERE $whereSql", $params);
      $rows = DB::all("SELECT id, title, slug, status, published_at, view_count, updated_at FROM articles WHERE $whereSql ORDER BY updated_at DESC LIMIT $perPage OFFSET $offset", $params);
      break;
    case 'videos':
      $total = (int)DB::scalar("SELECT COUNT(*) FROM videos WHERE $whereSql", $params);
      $rows = DB::all("SELECT id, youtube_id, title, playlist, status, is_featured, published_at FROM videos WHERE $whereSql ORDER BY created_at DESC LIMIT $perPage OFFSET $offset", $params);
      break;
    case 'faqs':
      $total = (int)DB::scalar("SELECT COUNT(*) FROM faqs WHERE $whereSql", $params);
      $rows = DB::all("SELECT id, question, category, sort_order, status FROM faqs WHERE $whereSql ORDER BY sort_order, id DESC LIMIT $perPage OFFSET $offset", $params);
      break;
    case 'pages':
      $total = (int)DB::scalar("SELECT COUNT(*) FROM pages WHERE $whereSql", $params);
      $rows = DB::all("SELECT id, title, slug, status, updated_at FROM pages WHERE $whereSql ORDER BY updated_at DESC LIMIT $perPage OFFSET $offset", $params);
      break;
    case 'announcements':
      $total = (int)DB::scalar("SELECT COUNT(*) FROM announcements WHERE $whereSql", $params);
      $rows = DB::all("SELECT id, message, severity, is_active, starts_at, ends_at, created_at FROM announcements WHERE $whereSql ORDER BY created_at DESC LIMIT $perPage OFFSET $offset", $params);
      break;
  }
} catch (\Throwable $e) { $rows = []; $total = 0; }

$cms = new CMSLayout('Content', 'content', 'content');
echo $cms->header();
?>
<div class="page-header">
  <h1>Content manager</h1>
  <div class="actions"><?php if (Auth::can('content.edit')): ?><a class="btn btn-primary" href="/admin/content_edit.php?type=<?php echo $type; ?>">+ Add <?php echo e(rtrim($type,'s')); ?></a><?php endif; ?></div>
</div>

<nav class="tabs" aria-label="Content tabs">
  <?php foreach ($types as $t): ?>
    <a href="/admin/content.php?type=<?php echo $t; ?>"<?php echo $type===$t?' class="active"':''; ?>><?php echo ucfirst($t); ?></a>
  <?php endforeach; ?>
</nav>

<form method="get" class="toolbar" role="search">
  <input type="hidden" name="type" value="<?php echo e($type); ?>">
  <div class="search"><label for="q" class="sr-only">Search</label><input id="q" name="q" value="<?php echo e($q); ?>" placeholder="Search <?php echo e($type); ?>…"></div>
  <button class="btn btn-primary" type="submit">Filter</button>
  <a class="btn btn-ghost" href="/admin/content.php?type=<?php echo e($type); ?>">Reset</a>
</form>

<div class="table-wrap">
  <table class="data">
    <thead><tr>
    <?php switch ($type):
      case 'articles': ?>
        <th>Title</th><th>Slug</th><th>Status</th><th>Published</th><th>Views</th><th>Updated</th><th>Actions</th>
      <?php break;
      case 'videos': ?>
        <th>YouTube ID</th><th>Title</th><th>Playlist</th><th>Featured</th><th>Status</th><th>Published</th><th>Actions</th>
      <?php break;
      case 'faqs': ?>
        <th>Question</th><th>Category</th><th>Sort</th><th>Status</th><th>Actions</th>
      <?php break;
      case 'pages': ?>
        <th>Title</th><th>Slug</th><th>Status</th><th>Updated</th><th>Actions</th>
      <?php break;
      case 'announcements': ?>
        <th>Message</th><th>Severity</th><th>Active</th><th>Starts</th><th>Ends</th><th>Created</th><th>Actions</th>
      <?php break;
    endswitch; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
      <?php switch ($type):
        case 'articles': ?>
          <td class="wrap"><a href="/admin/content_edit.php?type=articles&id=<?php echo (int)$r['id']; ?>"><?php echo e($r['title']); ?></a></td>
          <td class="nowrap"><?php echo e($r['slug']); ?></td>
          <td class="nowrap"><span class="badge badge-<?php echo $r['status']==='published'?'success':($r['status']==='archived'?'neutral':'warning'); ?>"><?php echo e($r['status']); ?></span></td>
          <td class="nowrap"><?php echo e($r['published_at']); ?></td>
          <td class="num"><?php echo number_format((int)$r['view_count']); ?></td>
          <td class="nowrap"><?php echo e($r['updated_at']); ?></td>
          <td class="nowrap"><a class="btn btn-sm btn-secondary" href="/admin/content_edit.php?type=articles&id=<?php echo (int)$r['id']; ?>">Edit</a></td>
        <?php break;
        case 'videos': ?>
          <td class="nowrap"><?php echo e($r['youtube_id']); ?></td>
          <td class="wrap"><a href="/admin/content_edit.php?type=videos&id=<?php echo (int)$r['id']; ?>"><?php echo e($r['title']); ?></a></td>
          <td class="nowrap"><?php echo e($r['playlist']); ?></td>
          <td class="nowrap"><?php echo $r['is_featured'] ? '★' : ''; ?></td>
          <td class="nowrap"><span class="badge badge-<?php echo $r['status']==='active'?'success':'warning'; ?>"><?php echo e($r['status']); ?></span></td>
          <td class="nowrap"><?php echo e($r['published_at']); ?></td>
          <td class="nowrap"><a class="btn btn-sm btn-secondary" href="/admin/content_edit.php?type=videos&id=<?php echo (int)$r['id']; ?>">Edit</a></td>
        <?php break;
        case 'faqs': ?>
          <td class="wrap"><a href="/admin/content_edit.php?type=faqs&id=<?php echo (int)$r['id']; ?>"><?php echo e($r['question']); ?></a></td>
          <td class="nowrap"><?php echo e($r['category']); ?></td>
          <td class="num"><?php echo (int)$r['sort_order']; ?></td>
          <td class="nowrap"><span class="badge badge-<?php echo $r['status']==='published'?'success':'warning'; ?>"><?php echo e($r['status']); ?></span></td>
          <td class="nowrap"><a class="btn btn-sm btn-secondary" href="/admin/content_edit.php?type=faqs&id=<?php echo (int)$r['id']; ?>">Edit</a></td>
        <?php break;
        case 'pages': ?>
          <td class="wrap"><a href="/admin/content_edit.php?type=pages&id=<?php echo (int)$r['id']; ?>"><?php echo e($r['title']); ?></a></td>
          <td class="nowrap"><?php echo e($r['slug']); ?></td>
          <td class="nowrap"><span class="badge badge-<?php echo $r['status']==='published'?'success':'warning'; ?>"><?php echo e($r['status']); ?></span></td>
          <td class="nowrap"><?php echo e($r['updated_at']); ?></td>
          <td class="nowrap"><a class="btn btn-sm btn-secondary" href="/admin/content_edit.php?type=pages&id=<?php echo (int)$r['id']; ?>">Edit</a></td>
        <?php break;
        case 'announcements': ?>
          <td class="wrap"><a href="/admin/content_edit.php?type=announcements&id=<?php echo (int)$r['id']; ?>"><?php echo e(mb_strlen($r['message']) > 80 ? mb_substr($r['message'],0,80).'…' : $r['message']); ?></a></td>
          <td class="nowrap"><?php echo e($r['severity']); ?></td>
          <td class="nowrap"><?php echo $r['is_active'] ? '<span class="badge badge-success">on</span>' : '<span class="badge badge-neutral">off</span>'; ?></td>
          <td class="nowrap"><?php echo e($r['starts_at']); ?></td>
          <td class="nowrap"><?php echo e($r['ends_at']); ?></td>
          <td class="nowrap"><?php echo e($r['created_at']); ?></td>
          <td class="nowrap"><a class="btn btn-sm btn-secondary" href="/admin/content_edit.php?type=announcements&id=<?php echo (int)$r['id']; ?>">Edit</a></td>
        <?php break;
      endswitch; ?>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <tr><td colspan="10" class="text-center text-muted">No <?php echo e($type); ?> yet. <?php if (Auth::can('content.edit')): ?><a href="/admin/content_edit.php?type=<?php echo e($type); ?>">Create one →</a><?php endif; ?></td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<nav class="pagination" aria-label="Pagination">
<?php
$pages = max(1, (int)ceil($total / $perPage));
for ($i = 1; $i <= $pages; $i++) {
  $q2 = array_merge($_GET, ['type' => $type, 'page' => $i]);
  if ($i === $page) echo '<span class="current" aria-current="page">' . $i . '</span>';
  else echo '<a href="/admin/content.php?' . http_build_query($q2) . '">' . $i . '</a>';
}
?>
</nav>
<?php
echo $cms->footer();
