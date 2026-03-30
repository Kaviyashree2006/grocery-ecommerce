<?php
require_once __DIR__.'/config/database.php';
try {
    $stmt=$pdo->query("SELECT p.*,c.name as cat_name,c.slug as cat_slug FROM products p JOIN categories c ON c.id=p.category_id WHERE p.featured=1 AND p.stock>0 ORDER BY p.created_at DESC");
    $deals=$stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e){ $deals=[]; }
$wishlisted=[];
if (isset($_SESSION['user'])) { try { $ws=$pdo->prepare("SELECT product_id FROM wishlist WHERE user_id=?"); $ws->execute([$_SESSION['user']['id']]); $wishlisted=$ws->fetchAll(PDO::FETCH_COLUMN); } catch(PDOException $e){} }
$pageTitle="Today's Deals — FreshCart";
require_once __DIR__.'/includes/header.php';
?>
<div class="container page-enter">
  <div class="page-section" style="padding-bottom:0">
    <div class="deals-banner">
      <div class="deals-title">🔥 Today's Hot Deals</div>
      <div class="deals-sub">Limited time offers — grab them before they're gone!</div>
      <div class="countdown-timer">
        <div class="countdown-block"><div class="countdown-num" id="cdHours">00</div><div class="countdown-label">Hours</div></div>
        <span class="countdown-sep">:</span>
        <div class="countdown-block"><div class="countdown-num" id="cdMins">00</div><div class="countdown-label">Mins</div></div>
        <span class="countdown-sep">:</span>
        <div class="countdown-block"><div class="countdown-num" id="cdSecs">00</div><div class="countdown-label">Secs</div></div>
      </div>
    </div>
  </div>
  <div class="page-section">
    <?php if(empty($deals)): ?>
      <div class="empty-state"><div class="empty-icon">🔥</div><div class="empty-title">No deals right now</div><div class="empty-sub">Check back soon for hot deals!</div><a href="/index.php" class="btn btn-primary btn-md btn-pill">Shop All</a></div>
    <?php else: ?>
      <div class="products-grid stagger-children"><?php foreach($deals as $p): ?><?php include __DIR__.'/includes/product_card.php'; ?><?php endforeach; ?></div>
    <?php endif; ?>
  </div>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
