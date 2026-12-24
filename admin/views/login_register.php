<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Account access — RP Beyond Limits CMS</title>
<link rel="stylesheet" href="/assets/css/styles.css">
<style>
  body { background: linear-gradient(135deg, #0d1452 0%, #1a237e 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: var(--sp-4); }
  .login-card { background: #fff; border-radius: var(--r-lg); padding: var(--sp-6); max-width: 480px; width: 100%; box-shadow: 0 8px 30px rgba(0,0,0,0.25); }
  .login-card h1 { text-align: center; }
</style>
</head>
<body>
<div class="login-card">
  <h1>Account access</h1>
  <div class="alert alert-info">
    <?php echo htmlspecialchars($msg ?? 'Account creation is managed by the site owner.'); ?>
  </div>
  <p style="text-align:center"><a class="btn btn-secondary" href="/admin/login.php">← Back to sign in</a></p>
</div>
</body>
</html>
