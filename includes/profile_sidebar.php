<?php
// includes/profile_sidebar.php
$currentPage = basename($_SERVER['PHP_SELF']);
$initials = strtoupper(substr($_SESSION['user']['name']??'U',0,1));
$parts = explode(' ', $_SESSION['user']['name']??'');
if (isset($parts[1])) $initials .= strtoupper(substr($parts[1],0,1));
?>
<div class="profile-sidebar">
  <div class="profile-sidebar-header">
    <div class="profile-avatar"><?= $initials ?></div>
    <div class="profile-name"><?= htmlspecialchars($_SESSION['user']['name']??'') ?></div>
    <div class="profile-email"><?= htmlspecialchars($_SESSION['user']['email']??'') ?></div>
  </div>
  <a href="/profile.php"  class="profile-nav-link <?= $currentPage==='profile.php' ?'active':'' ?>">👤 My Profile</a>
  <a href="/orders.php"   class="profile-nav-link <?= $currentPage==='orders.php'  ?'active':'' ?>">📦 My Orders</a>
  <a href="/wishlist.php" class="profile-nav-link <?= $currentPage==='wishlist.php'?'active':'' ?>">♡ Wishlist</a>
  <a href="/track_order.php" class="profile-nav-link <?= $currentPage==='track_order.php'?'active':'' ?>">🚚 Track Order</a>
  <a href="/logout.php"   class="profile-nav-link" style="color:var(--red)">🚪 Logout</a>
</div>
