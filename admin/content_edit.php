<?php
/**
 * CMS — Content editor (articles / videos / faqs / pages / announcements)
 *
 * GET  /admin/content_edit.php?type=articles&id=N    — edit existing
 * GET  /admin/content_edit.php?type=articles          — create new
 * POST                                                  — validate, slugify, persist + audit
 *
 * Permission: content.edit
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('content.edit');

$types = ['articles','videos','faqs','pages','announcements'];
$type = $_GET['type'] ?? 'articles';
if (!in_array($type, $types, true)) $type = 'articles';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isNew = ($id === 0);
$userId = (int)(Auth::user()['id'] ?? 0);
$errors = [];
$flash  = $_GET['flash'] ?? '';

function slugify(string $s): string {
  $s = strtolower(trim($s));
  $s = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $s);
  $s = preg_replace('/[\s_-]+/u', '-', $s);
  return trim($s, '-') ?: 'item';
}

// ---------- Field maps per type ----------
$fieldMaps = [
  'articles'      => ['title','slug','summary','body','category_id','learning_category_id','status','published_at'],
  'videos'        => ['youtube_id','title','description','playlist','topic_category','is_featured','status'],
  'faqs'          => ['question','answer','category','sort_order','status'],
  'pages'         => ['title','slug','body','status'],
  'announcements' => ['message','severity','is_active','starts_at','ends_at'],
];
$dateFields = ['published_at','starts_at','ends_at'];
$intFields  = ['category_id','learning_category_id','sort_order'];

// ---------- Load existing ----------
$row = null;
if (!$isNew) {
  $row = DB::one("SELECT * FROM {$type} WHERE id=?", [$id]);
  if (!$row) {
    http_response_code(404);
    echo '<main class="state"><h1>Not found</h1><p>No ' . e($type) . ' with that ID.</p><p><a class="btn btn-primary" href="/admin/content.php?type=' . e($type) . '">Back to ' . e($type) . '</a></p></main>';
    exit;
  }
}

// ---------- POST handler ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  Auth::requireCsrf();

  $data = [];
  foreach ($fieldMaps[$type] as $f) {
    if (in_array($f, $intFields, true)) {
      $data[$f] = $_POST[$f] !== '' ? (int)$_POST[$f] : null;
    } elseif (in_array($f, $dateFields, true)) {
      $data[$f] = trim((string)($_POST[$f] ?? '')) ?: null;
    } elseif ($f === 'is_active') {
      $data[$f] = isset($_POST['is_active']) ? 1 : 0;
    } else {
      $data[$f] = trim((string)($_POST[$f] ?? ''));
    }
  }

  // For articles/videos — author_id set on create
  if ($type === 'articles' && $isNew) $data['author_id'] = $userId;

  // Normalize slug where applicable
  if (in_array($type, ['articles','pages'], true)) {
    if (empty($data['slug'])) $data['slug'] = slugify($data['title']);
  }
  // Videos — youtube_id sanitise
  if ($type === 'videos') {
    $data['youtube_id'] = preg_replace('/[^A-Za-z0-9_-]/', '', $data['youtube_id']);
    if ($data['youtube_id'] === '') $errors[] = 'YouTube ID is required.';
  }
  // is_featured default 0 if not in map
  if ($type === 'videos' && !isset($data['is_featured'])) $data['is_featured'] = 0;

  // Required fields
  switch ($type) {
    case 'articles':
    case 'pages':
      if ($data['title'] === '') $errors[] = 'Title is required.';
      break;
    case 'faqs':
      if ($data['question'] === '') $errors[] = 'Question is required.';
      break;
    case 'announcements':
      if ($data['message'] === '') $errors[] = 'Message is required.';
      break;
  }

  // Uniqueness check for slug/youtube_id
  if (!$errors && in_array($type, ['articles','pages','videos'], true)) {
    $uniqueCol = $type === 'videos' ? 'youtube_id' : 'slug';
    $dup = DB::one("SELECT id FROM {$type} WHERE {$uniqueCol}=? AND id<>? LIMIT 1", [$data[$uniqueCol], $id]);
    if ($dup) $errors[] = 'Another ' . rtrim($type,'s') . ' already uses this ' . $uniqueCol . '.';
  }

  // Save & publish support
  $saveAction = $_POST['save_action'] ?? 'save';
  if ($saveAction === 'publish' && isset($data['status'])) {
    $data['status'] = $type === 'videos' ? 'active' : 'published';
  }

  if (!$errors) {
    try {
      $before = $row ? json_encode($row, JSON_UNESCAPED_UNICODE) : null;
      $cols = $fieldMaps[$type];
      if ($type === 'articles' && $isNew) $cols[] = 'author_id';

      if ($isNew) {
        $placeholders = implode(',', array_fill(0, count($cols), '?'));
        $colList = implode(',', $cols);
        $params  = array_map(fn($c) => $data[$c] ?? null, $cols);
        DB::pdo()->prepare("INSERT INTO {$type} ($colList) VALUES ($placeholders)")->execute($params);
        $id = (int)DB::pdo()->lastInsertId();
        $after = json_encode(DB::one("SELECT * FROM {$type} WHERE id=?", [$id]), JSON_UNESCAPED_UNICODE);
        Auth::audit($userId, "{$type}_create", $type, (string)$id, $before, $after);
      } else {
        $setClause = implode(', ', array_map(fn($c) => "$c=?", $cols));
        $params = array_map(fn($c) => $data[$c] ?? null, $cols);
        $params[] = $id;
        DB::pdo()->prepare("UPDATE {$type} SET $setClause WHERE id=?")->execute($params);
        $after = json_encode(DB::one("SELECT * FROM {$type} WHERE id=?", [$id]), JSON_UNESCAPED_UNICODE);
        Auth::audit($userId, "{$type}_edit", $type, (string)$id, $before, $after);
      }
      $flashMsg = $saveAction === 'publish' ? 'Saved and published.' : 'Saved.';
      redirect('/admin/content_edit.php?type=' . $type . '&id=' . $id . '&flash=' . urlencode($flashMsg));
    } catch (\Throwable $e) {
      $errors[] = 'Could not save. ' . (getenv('RPBL_DEBUG') ? e($e->getMessage()) : 'Please try again.');
    }
  }

  $row = $data;
}

// Build view values
$v = [];
foreach ($fieldMaps[$type] as $f) $v[$f] = $row[$f] ?? (in_array($f, $intFields, true) ? '' : '');

$cms = new CMSLayout(ucfirst($type) . ' editor', 'content', 'content');
echo $cms->header();
?>
<div class="page-header">
  <h1><?php echo $isNew ? 'New ' . rtrim($type,'s') : 'Edit ' . rtrim($type,'s'); ?></h1>
  <div class="actions"><a class="btn btn-ghost" href="/admin/content.php?type=<?php echo e($type); ?>">← Back to <?php echo e($type); ?></a></div>
</div>

<?php if ($flash): ?><div class="alert alert-success" role="status"><?php echo e($flash); ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert alert-error" role="alert"><strong>Please fix:</strong><ul style="margin:var(--sp-1) 0 0;padding-left:1.2em"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<form method="post">
<input type="hidden" name="csrf" value="<?php echo Auth::csrfToken(); ?>">
<input type="hidden" name="save_action" id="save_action" value="save">

<?php if ($type === 'articles'): ?>
  <div class="form-row">
    <div class="form-group">
      <label for="title">Title <span class="req">*</span></label>
      <input id="title" name="title" value="<?php echo e($v['title']); ?>" required maxlength="255">
    </div>
    <div class="form-group">
      <label for="slug">Slug</label>
      <input id="slug" name="slug" value="<?php echo e($v['slug']); ?>" maxlength="220">
      <p class="hint">Auto-generated from title if blank.</p>
    </div>
  </div>
  <div class="form-group">
    <label for="summary">Summary</label>
    <textarea id="summary" name="summary" rows="2"><?php echo e($v['summary']); ?></textarea>
  </div>
  <div class="form-group">
    <label for="body">Body</label>
    <textarea id="body" name="body" rows="12" style="font-family:var(--font-mono);font-size:0.88rem"><?php echo e($v['body']); ?></textarea>
    <p class="hint">Plain text or HTML. Markdown is not parsed by the CMS.</p>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="learning_category_id">Learning category</label>
      <select id="learning_category_id" name="learning_category_id">
        <option value="">— none —</option>
        <?php foreach (DB::all("SELECT id, name FROM learning_categories ORDER BY sort_order, name") as $c): ?>
          <option value="<?php echo (int)$c['id']; ?>"<?php echo (int)$v['learning_category_id']===(int)$c['id']?' selected':''; ?>><?php echo e($c['name']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label for="status">Status</label>
      <select id="status" name="status">
        <?php foreach (['draft','review','published','archived'] as $s): ?>
          <option value="<?php echo $s; ?>"<?php echo ($v['status'] ?? 'draft')===$s?' selected':''; ?>><?php echo ucfirst($s); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="form-group">
    <label for="published_at">Published at</label>
    <input id="published_at" name="published_at" type="datetime-local" value="<?php echo e(str_replace(' ', 'T', $v['published_at'] ?? '')); ?>">
  </div>

<?php elseif ($type === 'videos'): ?>
  <div class="form-row">
    <div class="form-group">
      <label for="youtube_id">YouTube ID <span class="req">*</span></label>
      <input id="youtube_id" name="youtube_id" value="<?php echo e($v['youtube_id']); ?>" required maxlength="20">
      <p class="hint">11-character video ID (e.g. <code>dQw4w9WgXcQ</code>).</p>
    </div>
    <div class="form-group">
      <label for="title">Title</label>
      <input id="title" name="title" value="<?php echo e($v['title']); ?>" maxlength="255">
    </div>
  </div>
  <div class="form-group">
    <label for="description">Description</label>
    <textarea id="description" name="description" rows="4"><?php echo e($v['description']); ?></textarea>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="playlist">Playlist</label>
      <input id="playlist" name="playlist" value="<?php echo e($v['playlist']); ?>" maxlength="190">
    </div>
    <div class="form-group">
      <label for="topic_category">Topic category</label>
      <input id="topic_category" name="topic_category" value="<?php echo e($v['topic_category']); ?>" maxlength="190">
    </div>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="status">Status</label>
      <select id="status" name="status">
        <?php foreach (['active','removed','private','embed_disabled','sync_failed'] as $s): ?>
          <option value="<?php echo $s; ?>"<?php echo ($v['status'] ?? 'active')===$s?' selected':''; ?>><?php echo e($s); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label for="is_featured" style="font-weight:400;margin-top:var(--sp-3)">
        <input type="checkbox" id="is_featured" name="is_featured" value="1"<?php echo (int)($v['is_featured'] ?? 0) ? ' checked' : ''; ?>> Featured
      </label>
    </div>
  </div>

<?php elseif ($type === 'faqs'): ?>
  <div class="form-group">
    <label for="question">Question <span class="req">*</span></label>
    <input id="question" name="question" value="<?php echo e($v['question']); ?>" required maxlength="255">
  </div>
  <div class="form-group">
    <label for="answer">Answer</label>
    <textarea id="answer" name="answer" rows="6"><?php echo e($v['answer']); ?></textarea>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="category">Category</label>
      <input id="category" name="category" value="<?php echo e($v['category']); ?>" maxlength="120">
    </div>
    <div class="form-group">
      <label for="sort_order">Sort order</label>
      <input id="sort_order" name="sort_order" type="number" value="<?php echo e($v['sort_order'] ?? 0); ?>">
    </div>
  </div>
  <div class="form-group">
    <label for="status">Status</label>
    <select id="status" name="status">
      <?php foreach (['draft','published','archived'] as $s): ?>
        <option value="<?php echo $s; ?>"<?php echo ($v['status'] ?? 'published')===$s?' selected':''; ?>><?php echo ucfirst($s); ?></option>
      <?php endforeach; ?>
    </select>
  </div>

<?php elseif ($type === 'pages'): ?>
  <div class="form-row">
    <div class="form-group">
      <label for="title">Title <span class="req">*</span></label>
      <input id="title" name="title" value="<?php echo e($v['title']); ?>" required maxlength="255">
    </div>
    <div class="form-group">
      <label for="slug">Slug</label>
      <input id="slug" name="slug" value="<?php echo e($v['slug']); ?>" maxlength="190">
    </div>
  </div>
  <div class="form-group">
    <label for="body">Body</label>
    <textarea id="body" name="body" rows="12" style="font-family:var(--font-mono);font-size:0.88rem"><?php echo e($v['body']); ?></textarea>
  </div>
  <div class="form-group">
    <label for="status">Status</label>
    <select id="status" name="status">
      <?php foreach (['draft','published','archived'] as $s): ?>
        <option value="<?php echo $s; ?>"<?php echo ($v['status'] ?? 'draft')===$s?' selected':''; ?>><?php echo ucfirst($s); ?></option>
      <?php endforeach; ?>
    </select>
  </div>

<?php elseif ($type === 'announcements'): ?>
  <div class="form-group">
    <label for="message">Message <span class="req">*</span></label>
    <textarea id="message" name="message" rows="3" required><?php echo e($v['message']); ?></textarea>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="severity">Severity</label>
      <select id="severity" name="severity">
        <?php foreach (['info','warning','success'] as $s): ?>
          <option value="<?php echo $s; ?>"<?php echo ($v['severity'] ?? 'info')===$s?' selected':''; ?>><?php echo ucfirst($s); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label for="is_active" style="font-weight:400;margin-top:var(--sp-3)">
        <input type="checkbox" id="is_active" name="is_active" value="1"<?php echo (int)($v['is_active'] ?? 1) ? ' checked' : ''; ?>> Active
      </label>
    </div>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="starts_at">Starts at</label>
      <input id="starts_at" name="starts_at" type="datetime-local" value="<?php echo e(str_replace(' ', 'T', $v['starts_at'] ?? '')); ?>">
    </div>
    <div class="form-group">
      <label for="ends_at">Ends at</label>
      <input id="ends_at" name="ends_at" type="datetime-local" value="<?php echo e(str_replace(' ', 'T', $v['ends_at'] ?? '')); ?>">
    </div>
  </div>
<?php endif; ?>

<p style="display:flex;gap:var(--sp-2);flex-wrap:wrap">
  <button class="btn btn-primary" type="submit" onclick="document.getElementById('save_action').value='save'; return true;">Save</button>
  <?php if (Auth::can('content.publish') && in_array($type, ['articles','pages','faqs','announcements'], true)): ?>
    <button class="btn btn-secondary" type="submit" onclick="document.getElementById('save_action').value='publish'; return true;">Save &amp; publish</button>
  <?php endif; ?>
  <a class="btn btn-ghost" href="/admin/content.php?type=<?php echo e($type); ?>">Cancel</a>
</p>
</form>
<?php
echo $cms->footer();
