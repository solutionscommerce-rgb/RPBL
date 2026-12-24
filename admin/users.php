<?php
/**
 * CMS — Users (CMS users list + add/edit)
 *
 * GET  /admin/users.php               — list
 * GET  /admin/users.php?edit=N        — edit form (N=0 → new)
 * POST                                  — create/update + audit
 *
 * Permission: directory.read for view, owner-only for edit/role changes
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requirePermission('directory.read');

$me = Auth::user();
$meId = (int)($me['id'] ?? 0);
$isOwner = $me['role'] === 'owner';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
$errors = [];
$flash  = $_GET['flash'] ?? '';

// ---------- POST handler ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!$isOwner) {
    http_response_code(403);
    echo '<main class="state"><h1>Not authorised</h1><p>Only the site owner can manage CMS accounts.</p></main>';
    exit;
  }
  Auth::requireCsrf();
  $id = (int)($_POST['id'] ?? 0);
  $email = trim(strtolower($_POST['email'] ?? ''));
  $name = trim($_POST['name'] ?? '');
  $role = $_POST['role'] ?? 'editor';
  $isActive = isset($_POST['is_active']) ? 1 : 0;
  $password = $_POST['password'] ?? '';
  $isNew = ($id === 0);

  // ---- Validate ----
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
  if ($name === '') $errors[] = 'Name is required.';
  if (!in_array($role, Auth::ROLES, true)) $errors[] = 'Unknown role.';
  // Only owners can create/grant owner role
  if ($role === 'owner' && !$isOwner) $errors[] = 'Only owners can hold the owner role.';
  // Can't demote self
  if ($id === $meId && $role !== 'owner') $errors[] = 'You cannot demote yourself.';
  if ($id === $meId && $isActive === 0) $errors[] = 'You cannot deactivate your own account.';
  if ($isNew && strlen($password) < Config::PASSWORD_MIN_LENGTH) $errors[] = 'Password must be at least ' . Config::PASSWORD_MIN_LENGTH . ' characters.';
  if (!$isNew && $password !== '' && strlen($password) < Config::PASSWORD_MIN_LENGTH) $errors[] = 'New password must be at least ' . Config::PASSWORD_MIN_LENGTH . ' characters.';

  // Email uniqueness
  if (!$errors) {
    $dup = DB::one("SELECT id FROM cms_users WHERE email=? AND id<>? LIMIT 1", [$email, $id]);
    if ($dup) $errors[] = 'Another user already uses that email.';
  }

  if (!$errors) {
    try {
      if ($isNew) {
        DB::pdo()->prepare(
          "INSERT INTO cms_users (email, name, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?)"
        )->execute([$email, $name, password_hash($password, PASSWORD_BCRYPT), $role, $isActive]);
        $id = (int)DB::pdo()->lastInsertId();
        Auth::audit($meId, 'cms_user_create', 'cms_users', (string)$id, null, json_encode(['email'=>$email,'role'=>$role]));
      } else {
        $before = json_encode(DB::one("SELECT id, email, name, role, is_active FROM cms_users WHERE id=?", [$id]), JSON_UNESCAPED_UNICODE);
        if ($password !== '') {
          DB::pdo()->prepare(
            "UPDATE cms_users SET email=?, name=?, role=?, is_active=?, password_hash=? WHERE id=?"
          )->execute([$email, $name, $role, $isActive, password_hash($password, PASSWORD_BCRYPT), $id]);
        } else {
          DB::pdo()->prepare(
            "UPDATE cms_users SET email=?, name=?, role=?, is_active=? WHERE id=?"
          )->execute([$email, $name, $role, $isActive, $id]);
        }
        Auth::audit($meId, 'cms_user_edit', 'cms_users', (string)$id, $before, json_encode(['email'=>$email,'name'=>$name,'role'=>$role,'is_active'=>$isActive]));
      }
      redirect('/admin/users.php?flash=' . urlencode('Saved.'));
    } catch (\Throwable $e) {
      $errors[] = 'Could not save user. ' . (getenv('RPBL_DEBUG') ? e($e->getMessage()) : '');
    }
  }
  $editId = $id;
}

// ---------- Load list ----------
try {
  $users = DB::all("SELECT id, email, name, role, is_active, last_login_at, created_at FROM cms_users ORDER BY role, email");
} catch (\Throwable $e) { $users = []; }

// ---------- Edit row ----------
$editing = null;
if ($editId !== null) {
  if ($editId === 0) {
    $editing = ['id' => 0, 'email' => '', 'name' => '', 'role' => 'editor', 'is_active' => 1];
  } else {
    $editing = DB::one("SELECT id, email, name, role, is_active FROM cms_users WHERE id=?", [$editId]);
    if (!$editing) $editing = null;
  }
}

$cms = new CMSLayout('CMS users', 'users', 'users');
echo $cms->header();
?>
<div class="page-header">
  <h1>CMS users</h1>
  <div class="actions">
    <?php if ($isOwner): ?>
      <a class="btn <?php echo $editing ? 'btn-ghost' : 'btn-primary'; ?>" href="/admin/users.php<?php echo $editing ? '' : '?edit=0'; ?>"><?php echo $editing ? 'Cancel edit' : '+ Add user'; ?></a>
    <?php endif; ?>
  </div>
</div>

<?php if ($flash): ?><div class="alert alert-success" role="status"><?php echo e($flash); ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert alert-error" role="alert"><strong>Please fix:</strong><ul style="margin:var(--sp-1) 0 0;padding-left:1.2em"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<?php if ($editing): $v = $editing; $isNew = ((int)$v['id']) === 0; ?>
  <form method="post" class="card">
    <input type="hidden" name="csrf" value="<?php echo Auth::csrfToken(); ?>">
    <input type="hidden" name="id" value="<?php echo (int)$v['id']; ?>">
    <h2 style="margin-top:0"><?php echo $isNew ? 'New CMS user' : 'Edit ' . e($v['email']); ?></h2>
    <div class="form-row">
      <div class="form-group">
        <label for="email">Email <span class="req">*</span></label>
        <input id="email" name="email" type="email" value="<?php echo e($v['email']); ?>" required>
      </div>
      <div class="form-group">
        <label for="name">Display name <span class="req">*</span></label>
        <input id="name" name="name" value="<?php echo e($v['name']); ?>" required maxlength="190">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="role">Role <span class="req">*</span></label>
        <select id="role" name="role">
          <?php foreach (Auth::ROLES as $r): ?>
            <option value="<?php echo $r; ?>"<?php echo $v['role']===$r?' selected':''; ?><?php echo $r==='owner' && !$isOwner ? ' disabled':''; ?>><?php echo ucfirst($r); ?></option>
          <?php endforeach; ?>
        </select>
        <p class="hint">Owner has full access. Editors manage directory + content + trials + support. Reviewers publish/archive. Support handles tickets. Tech runs imports + system.</p>
      </div>
      <div class="form-group">
        <label for="is_active" style="font-weight:400;margin-top:var(--sp-3)">
          <input type="checkbox" id="is_active" name="is_active" value="1"<?php echo (int)$v['is_active'] ? ' checked' : ''; ?>> Active
        </label>
      </div>
    </div>
    <div class="form-group">
      <label for="password"><?php echo $isNew ? 'Password' : 'New password'; ?> <span class="req"><?php echo $isNew ? '*' : ''; ?></span></label>
      <input id="password" name="password" type="password" autocomplete="new-password" <?php echo $isNew ? 'required' : ''; ?> minlength="<?php echo (int)Config::PASSWORD_MIN_LENGTH; ?>">
      <p class="hint">Minimum <?php echo (int)Config::PASSWORD_MIN_LENGTH; ?> characters. Stored as a bcrypt hash. Leave blank when editing to keep the existing password.</p>
    </div>
    <p style="display:flex;gap:var(--sp-2)">
      <button class="btn btn-primary" type="submit">Save</button>
      <a class="btn btn-ghost" href="/admin/users.php">Cancel</a>
    </p>
  </form>
<?php endif; ?>

<h2>All CMS users</h2>
<div class="table-wrap">
  <table class="data">
    <thead><tr><th>ID</th><th>Email</th><th>Name</th><th>Role</th><th>Active</th><th>Last login</th><th>Created</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td class="num"><?php echo (int)$u['id']; ?></td>
        <td class="wrap"><?php echo e($u['email']); ?></td>
        <td class="wrap"><?php echo e($u['name']); ?> <?php if ((int)$u['id'] === $meId): ?><span class="text-muted" style="font-size:0.8rem">(you)</span><?php endif; ?></td>
        <td class="nowrap"><span class="badge badge-<?php echo $u['role']==='owner'?'info':'neutral'; ?>"><?php echo e($u['role']); ?></span></td>
        <td class="nowrap"><?php echo (int)$u['is_active'] ? '<span class="badge badge-success">on</span>' : '<span class="badge badge-error">off</span>'; ?></td>
        <td class="nowrap"><?php echo e($u['last_login_at']); ?></td>
        <td class="nowrap"><?php echo e($u['created_at']); ?></td>
        <td class="nowrap">
          <?php if ($isOwner): ?><a class="btn btn-sm btn-secondary" href="/admin/users.php?edit=<?php echo (int)$u['id']; ?>">Edit</a><?php else: ?><span class="text-muted">read-only</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="8" class="text-center text-muted">No CMS users.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php if (!$isOwner): ?>
  <div class="alert alert-warning" role="note">You can view the user list but only the site owner can create or modify CMS accounts.</div>
<?php endif; ?>
<?php
echo $cms->footer();
