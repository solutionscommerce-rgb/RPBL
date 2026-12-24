<?php
/**
 * CMS — Site settings + feature flags + announcement shortcut
 *
 * Tabs:
 *   site           — app_settings key/value pairs editable
 *   features       — feature_flags toggles
 *   announcements  — shortcut → content.php?type=announcements
 *
 * Permission: owner only (Auth::requireRole(['owner']))
 */

require __DIR__ . '/includes/bootstrap.php';
use RPBL\Auth;
use RPBL\DB;
use RPBL\CMSLayout;
use RPBL\Config;

if (!Auth::check()) { header('Location: /admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
Auth::requireRole(['owner']);

$tab = $_GET['tab'] ?? 'site';
if (!in_array($tab, ['site','features','announcements'], true)) $tab = 'site';
$userId = (int)(Auth::user()['id'] ?? 0);
$errors = [];
$flash  = $_GET['flash'] ?? '';

// ---------- Site settings: editable keys ----------
$siteKeys = [
  'site_name'              => ['label' => 'Site name',           'type' => 'text'],
  'site_tagline'           => ['label' => 'Site tagline',         'type' => 'text'],
  'contact_email'          => ['label' => 'Contact email',       'type' => 'email'],
  'youtube_channel_id'     => ['label' => 'YouTube channel ID',  'type' => 'text'],
  'maintenance_message'    => ['label' => 'Maintenance message (blank = off)', 'type' => 'text'],
  'homepage_hero_title'    => ['label' => 'Homepage hero title',  'type' => 'text'],
  'homepage_hero_subtitle' => ['label' => 'Homepage hero subtitle', 'type' => 'text'],
  'default_country'        => ['label' => 'Default country',      'type' => 'text'],
  'review_interval_days'   => ['label' => 'Review interval (days)', 'type' => 'number'],
];

$featureKeys = ['affiliate_catalogue','ai_assistant','trial_explorer','announcements','video_notifications','promotional_areas','subscriptions'];
$featureLabels = [
  'affiliate_catalogue' => 'Affiliate catalogue (commission-bearing products)',
  'ai_assistant'        => 'AI assistant / chat sidebar',
  'trial_explorer'      => 'Clinical trials explorer',
  'announcements'       => 'Site-wide announcement banner',
  'video_notifications' => 'YouTube video notifications',
  'promotional_areas'   => 'Promotional areas on key pages',
  'subscriptions'       => 'Email subscriptions / paid content',
];

// ---------- POST handler ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  Auth::requireCsrf();
  try {
    if ($tab === 'site') {
      $before = json_encode(Config::getAllSettings(), JSON_UNESCAPED_UNICODE);
      foreach ($siteKeys as $k => $meta) {
        $v = trim($_POST[$k] ?? '');
        Config::setSetting($k, $v);
      }
      $after = json_encode(Config::getAllSettings(), JSON_UNESCAPED_UNICODE);
      Auth::audit($userId, 'settings_update', 'app_settings', '', $before, $after);
      redirect('/admin/settings.php?tab=site&flash=' . urlencode('Settings saved.'));
    } elseif ($tab === 'features') {
      $beforeArr = [];
      foreach ($featureKeys as $k) $beforeArr[$k] = Config::isFeatureEnabled($k);
      foreach ($featureKeys as $k) {
        $on = isset($_POST['flag_' . $k]);
        Config::setFeature($k, $on);
      }
      $afterArr = [];
      foreach ($featureKeys as $k) $afterArr[$k] = Config::isFeatureEnabled($k);
      Auth::audit($userId, 'feature_flags_update', 'feature_flags', '', json_encode($beforeArr), json_encode($afterArr));
      redirect('/admin/settings.php?tab=features&flash=' . urlencode('Feature flags saved.'));
    }
  } catch (\Throwable $e) {
    $errors[] = 'Could not save. ' . (getenv('RPBL_DEBUG') ? e($e->getMessage()) : '');
  }
}

// ---------- Load values ----------
$settings = Config::getAllSettings();
$flagStates = [];
foreach ($featureKeys as $k) $flagStates[$k] = Config::isFeatureEnabled($k);

$cms = new CMSLayout('Settings', 'settings', 'settings');
echo $cms->header();
?>
<div class="page-header"><h1>Settings</h1></div>

<?php if ($flash): ?><div class="alert alert-success" role="status"><?php echo e($flash); ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert alert-error" role="alert"><?php foreach ($errors as $err): ?><p style="margin:0"><?php echo e($err); ?></p><?php endforeach; ?></div><?php endif; ?>

<nav class="tabs" aria-label="Settings tabs">
  <a href="/admin/settings.php?tab=site"<?php echo $tab==='site'?' class="active"':''; ?>>Site</a>
  <a href="/admin/settings.php?tab=features"<?php echo $tab==='features'?' class="active"':''; ?>>Features</a>
  <a href="/admin/settings.php?tab=announcements"<?php echo $tab==='announcements'?' class="active"':''; ?>>Announcements</a>
</nav>

<?php if ($tab === 'site'): ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?php echo Auth::csrfToken(); ?>">
    <div class="card">
      <h2 style="margin-top:0">Site identity</h2>
      <div class="form-group">
        <label for="site_name">Site name</label>
        <input id="site_name" name="site_name" value="<?php echo e($settings['site_name'] ?? ''); ?>">
      </div>
      <div class="form-group">
        <label for="site_tagline">Site tagline</label>
        <input id="site_tagline" name="site_tagline" value="<?php echo e($settings['site_tagline'] ?? ''); ?>">
      </div>
      <div class="form-group">
        <label for="homepage_hero_title">Homepage hero title</label>
        <input id="homepage_hero_title" name="homepage_hero_title" value="<?php echo e($settings['homepage_hero_title'] ?? ''); ?>">
      </div>
      <div class="form-group">
        <label for="homepage_hero_subtitle">Homepage hero subtitle</label>
        <input id="homepage_hero_subtitle" name="homepage_hero_subtitle" value="<?php echo e($settings['homepage_hero_subtitle'] ?? ''); ?>">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="default_country">Default country</label>
          <input id="default_country" name="default_country" value="<?php echo e($settings['default_country'] ?? ''); ?>" list="country-list">
          <p class="hint">Used as the default filter on the public directory page.</p>
        </div>
        <div class="form-group">
          <label for="review_interval_days">Review interval (days)</label>
          <input id="review_interval_days" name="review_interval_days" type="number" value="<?php echo e($settings['review_interval_days'] ?? '365'); ?>">
          <p class="hint">Entries older than this are flagged for review on the dashboard.</p>
        </div>
      </div>
    </div>

    <div class="card">
      <h2 style="margin-top:0">Contact &amp; integrations</h2>
      <div class="form-row">
        <div class="form-group">
          <label for="contact_email">Contact email</label>
          <input id="contact_email" name="contact_email" type="email" value="<?php echo e($settings['contact_email'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label for="youtube_channel_id">YouTube channel ID</label>
          <input id="youtube_channel_id" name="youtube_channel_id" value="<?php echo e($settings['youtube_channel_id'] ?? ''); ?>">
        </div>
      </div>
    </div>

    <div class="card">
      <h2 style="margin-top:0">Maintenance mode</h2>
      <div class="form-group">
        <label for="maintenance_message">Maintenance message (blank = off)</label>
        <input id="maintenance_message" name="maintenance_message" value="<?php echo e($settings['maintenance_message'] ?? ''); ?>">
        <p class="hint">When non-empty, the public site shows this banner instead of the directory.</p>
      </div>
    </div>

    <button class="btn btn-primary" type="submit">Save settings</button>
  </form>

<?php elseif ($tab === 'features'): ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?php echo Auth::csrfToken(); ?>">
    <div class="card">
      <h2 style="margin-top:0">Feature flags</h2>
      <p class="text-muted">Toggle experimental or optional features. The public site respects these flags.</p>
      <?php foreach ($featureKeys as $k): ?>
        <div class="stat-row" style="align-items:center">
          <div>
            <strong><?php echo e(ucfirst(str_replace('_',' ',$k))); ?></strong><br>
            <span class="text-muted" style="font-size:0.85rem"><?php echo e($featureLabels[$k] ?? ''); ?></span>
          </div>
          <label style="font-weight:400;display:inline-flex;align-items:center;gap:var(--sp-2)">
            <input type="checkbox" name="flag_<?php echo $k; ?>" value="1"<?php echo $flagStates[$k] ? ' checked' : ''; ?> aria-label="Enable <?php echo e($k); ?>">
            <span class="badge badge-<?php echo $flagStates[$k] ? 'success' : 'neutral'; ?>"><?php echo $flagStates[$k] ? 'ON' : 'OFF'; ?></span>
          </label>
        </div>
      <?php endforeach; ?>
    </div>
    <button class="btn btn-primary" type="submit">Save feature flags</button>
  </form>

<?php elseif ($tab === 'announcements'): ?>
  <div class="card">
    <h2 style="margin-top:0">Announcements</h2>
    <p>Announcements are managed in the <strong>Content → Announcements</strong> tab. Click below to view, edit, or create new announcements.</p>
    <p>
      <a class="btn btn-primary" href="/admin/content.php?type=announcements">Go to announcements</a>
      <a class="btn btn-secondary" href="/admin/content_edit.php?type=announcements">+ Add announcement</a>
    </p>
    <h3>Current active announcements</h3>
    <?php
      $active = DB::all("SELECT id, message, severity, starts_at, ends_at FROM announcements WHERE is_active=1 ORDER BY created_at DESC LIMIT 10");
    ?>
    <ul style="list-style:none;padding:0;margin:0">
      <?php foreach ($active as $a): ?>
        <li class="stat-row" style="align-items:center">
          <div>
            <span class="badge badge-<?php echo $a['severity']==='warning'?'warning':($a['severity']==='success'?'success':'info'); ?>"><?php echo e($a['severity']); ?></span>
            <span style="margin-left:var(--sp-2)"><?php echo e(mb_strlen($a['message']) > 100 ? mb_substr($a['message'],0,100).'…' : $a['message']); ?></span>
          </div>
          <a class="btn btn-sm btn-ghost" href="/admin/content_edit.php?type=announcements&id=<?php echo (int)$a['id']; ?>">Edit</a>
        </li>
      <?php endforeach; ?>
      <?php if (!$active): ?>
        <li class="text-muted">No active announcements.</li>
      <?php endif; ?>
    </ul>
  </div>
<?php endif; ?>

<datalist id="country-list"><?php foreach (DB::all("SELECT name FROM countries ORDER BY name") as $c): ?><option value="<?php echo e($c['name']); ?>"><?php endforeach; ?></datalist>
<?php
echo $cms->footer();
