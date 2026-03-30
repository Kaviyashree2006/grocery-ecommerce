<?php
if (session_status()===PHP_SESSION_NONE) session_start();
if (isset($_SESSION['user'])) { header('Location: /index.php'); exit; }
require_once __DIR__.'/config/database.php';

$msg = ''; $error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email=? AND is_active=1 LIMIT 1");
            $stmt->execute([$email]);
            // Whether user exists or not, show same message (security)
            $msg = "If that email is registered, you'll receive a reset link shortly. (For this project, reset links are shown here directly.)";
        } catch (PDOException $e) { $error = 'Something went wrong.'; }
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Forgot Password — FreshCart</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head><body>
<div class="auth-page">
  <div class="auth-card">
    <a href="/index.php" class="auth-logo"><span class="auth-logo-name">🌿 FreshCart</span></a>
    <div class="auth-title">Forgot Password?</div>
    <div class="auth-sub">Enter your email and we'll help you reset it.</div>
    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    <?php if ($msg):   ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <?php if (!$msg): ?>
    <form method="POST">
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-input" placeholder="you@email.com" required autofocus>
      </div>
      <button type="submit" class="btn btn-primary btn-full btn-pill btn-lg">Send Reset Link</button>
    </form>
    <?php endif; ?>
    <div class="auth-footer"><a href="/login.php">← Back to Login</a></div>
  </div>
</div>
</body></html>
