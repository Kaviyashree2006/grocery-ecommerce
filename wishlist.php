<?php
if (session_status()===PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php?redirect='.urlencode('/wishlist.php')); exit; }
require_once __DIR__.'/config/database.php';

try {
    $stmt=$pdo->prepare("SELECT p.*,c.name as cat_name,c.slug as cat_slug FROM wishlist w JOIN products p ON p.id=w.product_id JOIN categories c ON c.id=p.category_id WHERE w.user_id=? ORDER BY w.created_at DESC");
    $stmt->execute([$_SESSION['user']['id']]);
    $wishlistItems=$stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e){ $wishlistItems=[]; }
$wishlisted=array_column($wishlistItems,'id');
$pageTitle='My Wishlist — FreshCart';
require_once __DIR__.'/includes/header.php';
?>
<div class="container page-enter">
  <div class="profile-layout" style="padding-top:28px">
    <?php include __DIR__.'/includes/profile_sidebar.php'; ?>
    <div>
      <h2 style="font-family:var(--font-head);font-size:1.4rem;font-weight:800;margin-bottom:20px">My Wishlist (<?=count($wishlistItems)?>)</h2>
      <?php if(empty($wishlistItems)): ?>
        <div class="empty-state">
          <div class="empty-icon">♡</div>
          <div class="empty-title">Your wishlist is empty</div>
          <div class="empty-sub">Save products you love by clicking the heart icon.</div>
          <a href="/index.php" class="btn btn-primary btn-md btn-pill">Explore Products</a>
        </div>
      <?php else: ?>
        <div class="products-grid stagger-children">
          <?php foreach($wishlistItems as $p): ?><?php include __DIR__.'/includes/product_card.php'; ?><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
