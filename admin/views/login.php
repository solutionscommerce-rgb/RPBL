<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in — RP Beyond Limits CMS</title>
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="/assets/css/styles.css">
<style>
  body { background: linear-gradient(135deg, #0d1452 0%, #1a237e 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: var(--sp-4); }
  .login-card { background: #fff; border-radius: var(--r-lg); padding: var(--sp-6); max-width: 420px; width: 100%; box-shadow: 0 8px 30px rgba(0,0,0,0.25); }
  .login-logo { text-align: center; margin-bottom: var(--sp-4); }
  .login-logo img { width: 56px; height: 56px; }
  .login-card h1 { text-align: center; margin: 0 0 var(--sp-1); }
  .login-card p.lead { text-align: center; color: var(--text-muted); margin: 0 0 var(--sp-5); font-size: 0.95rem; }
  .login-card .form-group label { font-weight: 600; }
  .login-card .btn { width: 100%; justify-content: center; padding: var(--sp-3); font-size: 1rem; }
  .login-errors { background: var(--error-bg); color: var(--error-fg); padding: var(--sp-3); border-radius: var(--r-sm); margin-bottom: var(--sp-4); font-size: 0.9rem; }
  .login-card .back-link { display: block; text-align: center; margin-top: var(--sp-4); font-size: 0.88rem; }
</style>
</head>
<body>
<div class="login-card">
  <div class="login-logo"><img src="/assets/img/logo.svg" alt="RP Beyond Limits"></div>
  <h1>CMS sign in</h1>
  <p class="lead">Content Management System</p>
  <?php if (!empty($errors)): ?>
    <div class="login-errors" role="alert">
      <?php foreach ($errors as $err): ?><p style="margin:0 0 var(--sp-1)"><?php echo htmlspecialchars($err); ?></p><?php endforeach; ?>
    </div>
  <?php endif; ?>
  <form method="post" autocomplete="on">
    <div class="form-group">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" required value="<?php echo htmlspecialchars($prefill); ?>" autocomplete="username" autofocus>
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" required autocomplete="current-password">
    </div>
    <button class="btn btn-primary" type="submit">Sign in</button>
  </form>
  <a class="back-link" href="/">← Back to website</a>
</div>
</body>
</html>
