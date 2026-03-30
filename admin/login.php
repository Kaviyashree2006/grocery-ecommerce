<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['admin'])) { header('Location: /admin/index.php'); exit; }

define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if ($u === ADMIN_USER && $p === ADMIN_PASS) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        header('Location: /admin/index.php'); exit;
    }
    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login — FreshCart</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="/assets/css/style.css">
</head><body>
<div class="auth-page" style="background:linear-gradient(135deg,#0f1923 0%,#1a2a3a 100%)">
  <div class="auth-card">
    <a href="/index.php" class="auth-logo"><span class="auth-logo-name">🌿 FreshCart</span></a>
    <div class="auth-tagline" style="color:var(--muted)">Admin Panel</div>
    <div class="auth-title">Admin Login</div>
    <div class="auth-sub">Enter your credentials to access the dashboard</div>
    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    <form method="POST" novalidate>
      <div class="form-group">
        <label class="form-label">Username</label>
        <div class="input-wrap">
          <span class="input-icon">👤</span>
          <input type="text" name="username" class="form-input" placeholder="admin"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                 required autofocus autocomplete="username">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <div class="input-wrap">
          <span class="input-icon">🔒</span>
          <input type="password" name="password" id="adminPass" class="form-input"
                 placeholder="••••••••" required autocomplete="current-password">
          <span class="input-icon-right" data-toggle-password="adminPass">👁</span>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-full btn-pill btn-lg" style="margin-top:8px">
        Login to Dashboard →
      </button>
    </form>
    <div class="auth-footer"><a href="/index.php" style="color:var(--muted)">← Back to Store</a></div>
  </div>
</div>
<script src="/assets/js/main.js"></script>
</body></html>
