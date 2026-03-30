<?php
if (session_status()===PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php?redirect='.urlencode('/profile.php')); exit; }
require_once __DIR__.'/config/database.php';

$msg=''; $error='';
try { $stmt=$pdo->prepare("SELECT * FROM users WHERE id=? LIMIT 1"); $stmt->execute([$_SESSION['user']['id']]); $user=$stmt->fetch(PDO::FETCH_ASSOC); } catch(PDOException $e){ $user=[]; }

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (isset($_POST['update_profile'])) {
        $name=$trim=trim($_POST['name']??''); $phone=trim($_POST['phone']??'');
        if (empty($name)) { $error='Name is required.'; }
        else {
            try { $stmt=$pdo->prepare("UPDATE users SET name=?,phone=? WHERE id=?"); $stmt->execute([$name,$phone,$_SESSION['user']['id']]); $_SESSION['user']['name']=$name; $msg='Profile updated!'; header('Location: /profile.php?success=1'); exit; } catch(PDOException $e){ $error='Update failed.'; }
        }
    }
    if (isset($_POST['change_password'])) {
        $current=$_POST['current_password']??''; $new=$_POST['new_password']??''; $confirm=$_POST['confirm_new']??'';
        if (!password_verify($current,$user['password'])) { $error='Current password is incorrect.'; }
        elseif (strlen($new)<6)                            { $error='New password must be at least 6 characters.'; }
        elseif ($new!==$confirm)                           { $error='New passwords do not match.'; }
        else { try { $stmt=$pdo->prepare("UPDATE users SET password=? WHERE id=?"); $stmt->execute([password_hash($new,PASSWORD_DEFAULT),$_SESSION['user']['id']]); $msg='Password changed!'; } catch(PDOException $e){ $error='Failed to change password.'; } }
    }
}

$initials=strtoupper(substr($user['name']??'U',0,1));
$parts=explode(' ',$user['name']??'');
if (isset($parts[1])) $initials.=strtoupper(substr($parts[1],0,1));

$pageTitle='My Profile — FreshCart';
require_once __DIR__.'/includes/header.php';
?>
<div class="container page-enter">
  <div class="profile-layout" style="padding-top:28px">
    <?php include __DIR__.'/includes/profile_sidebar.php'; ?>
    <div>
      <?php if (isset($_GET['success'])): ?><div class="alert alert-success">✓ Profile updated successfully!</div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-error"><?=$error?></div><?php endif; ?>

      <!-- Edit profile -->
      <div style="background:var(--bg-card);border:1.5px solid var(--border);border-radius:var(--radius);padding:24px;margin-bottom:16px">
        <h3 style="font-family:var(--font-head);font-weight:800;margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid var(--border)">Edit Profile</h3>
        <form method="POST">
          <div class="form-row">
            <div class="form-group"><label class="form-label">Full Name</label><input type="text" name="name" class="form-input" value="<?=htmlspecialchars($user['name']??'')?>" required></div>
            <div class="form-group"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-input" value="<?=htmlspecialchars($user['phone']??'')?>"></div>
          </div>
          <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-input" value="<?=htmlspecialchars($user['email']??'')?>" disabled style="opacity:.6"></div>
          <button type="submit" name="update_profile" class="btn btn-primary btn-md btn-pill">Save Changes</button>
        </form>
      </div>

      <!-- Change password -->
      <div style="background:var(--bg-card);border:1.5px solid var(--border);border-radius:var(--radius);padding:24px">
        <h3 style="font-family:var(--font-head);font-weight:800;margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid var(--border)">Change Password</h3>
        <form method="POST">
          <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-input" required></div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-input" required></div>
            <div class="form-group"><label class="form-label">Confirm New</label><input type="password" name="confirm_new" class="form-input" required></div>
          </div>
          <button type="submit" name="change_password" class="btn btn-outline btn-md btn-pill">Change Password</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
