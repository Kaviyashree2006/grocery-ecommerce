<?php
// register.php
if (session_status()===PHP_SESSION_NONE) session_start();
if (isset($_SESSION['user'])) { header('Location: /index.php'); exit; }
require_once __DIR__.'/config/database.php';

$errors = []; $success = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name     = trim($_POST['name']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $phone    = trim($_POST['phone']    ?? '');
    $password = $_POST['password']      ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (empty($name))                          $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 6)                 $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)                $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        try {
            $check = $pdo->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
            $check->execute([$email]);
            if ($check->fetch()) {
                $errors[] = 'This email is already registered. <a href="/login.php">Login instead?</a>';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name,email,phone,password,is_active,created_at) VALUES (?,?,?,?,1,NOW())");
                $stmt->execute([$name, $email, $phone, $hash]);
                $userId = $pdo->lastInsertId();
                session_regenerate_id(true);
                $_SESSION['user'] = ['id'=>$userId,'name'=>$name,'email'=>$email];
                header('Location: /index.php'); exit;
            }
        } catch (PDOException $e) { $errors[] = 'Registration failed. Please try again.'; }
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Register — FreshCart</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="/assets/css/style.css">
</head><body>
<div class="auth-page">
  <div class="auth-card">
    <a href="/index.php" class="auth-logo"><span class="auth-logo-name">🌿 FreshCart</span></a>
    <div class="auth-tagline">Fresh groceries at your door</div>
    <div class="auth-title">Create Account</div>
    <div class="auth-sub">Join FreshCart and start ordering fresh!</div>
    <?php foreach($errors as $e): ?><div class="alert alert-error"><?= $e ?></div><?php endforeach; ?>
    <form method="POST" novalidate>
      <div class="form-group">
        <label class="form-label">Full Name <span>*</span></label>
        <input type="text" name="name" class="form-input" placeholder="Kaviya S." value="<?= htmlspecialchars($_POST['name']??'') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Email Address <span>*</span></label>
        <input type="email" name="email" class="form-input" placeholder="you@email.com" value="<?= htmlspecialchars($_POST['email']??'') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Phone Number</label>
        <input type="tel" name="phone" class="form-input" placeholder="+91 98765 43210" value="<?= htmlspecialchars($_POST['phone']??'') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Password <span>*</span></label>
        <div class="input-wrap">
          <input type="password" name="password" id="password" class="form-input" placeholder="Minimum 6 characters" required>
          <span class="input-icon-right" data-toggle-password="password">👁</span>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm Password <span>*</span></label>
        <div class="input-wrap">
          <input type="password" name="confirm_password" id="confirmPassword" class="form-input" placeholder="Repeat password" required>
          <span class="input-icon-right" data-toggle-password="confirmPassword">👁</span>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-full btn-pill btn-lg" style="margin-top:8px">Create Account →</button>
    </form>
    <div class="auth-footer">Already have an account? <a href="/login.php">Login here</a></div>
  </div>
</div>
<script src="/assets/js/main.js"></script>
</body></html>
