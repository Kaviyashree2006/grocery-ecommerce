<?php
if (session_status()===PHP_SESSION_NONE) session_start();
if (isset($_SESSION['user'])) { header('Location: /index.php'); exit; }
require_once __DIR__.'/config/database.php';

$error    = '';
$redirect = htmlspecialchars($_GET['redirect'] ?? '/index.php');

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']       ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email=? AND is_active=1 LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = ['id'=>$user['id'],'name'=>$user['name'],'email'=>$user['email']];
                $dest = filter_var($redirect, FILTER_VALIDATE_URL) ? $redirect : '/index.php';
                header("Location: $dest"); exit;
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) { $error = 'Login failed. Please try again.'; }
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login — FreshCart</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="/assets/css/style.css">
</head><body>
<div class="auth-page">
  <div class="auth-card">
    <a href="/index.php" class="auth-logo"><span class="auth-logo-name">🌿 FreshCart</span></a>
    <div class="auth-tagline">Fresh groceries at your door</div>
    <div class="auth-title">Welcome Back!</div>
    <div class="auth-sub">Sign in to your FreshCart account</div>
    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    <?php if (isset($_GET['registered'])): ?><div class="alert alert-success">✓ Account created! Please login.</div><?php endif; ?>
    <form method="POST" novalidate>
      <input type="hidden" name="redirect" value="<?= $redirect ?>">
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-input" placeholder="you@email.com" value="<?= htmlspecialchars($_POST['email']??'') ?>" required autofocus>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <div class="input-wrap">
          <input type="password" name="password" id="password" class="form-input" placeholder="Your password" required>
          <span class="input-icon-right" data-toggle-password="password">👁</span>
        </div>
      </div>
      <div style="text-align:right;margin-bottom:16px">
        <a href="/forgot_password.php" style="font-size:.82rem;color:var(--green)">Forgot password?</a>
      </div>
      <button type="submit" class="btn btn-primary btn-full btn-pill btn-lg">Login →</button>
    </form>
    <div class="auth-footer">Don't have an account? <a href="/register.php">Register free</a></div>
  </div>
</div>
<script src="/assets/js/main.js"></script>
</body></html>
