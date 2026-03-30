<?php
if (session_status()===PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php?redirect='.urlencode('/orders.php')); exit; }
require_once __DIR__.'/config/database.php';

try {
    $stmt=$pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user']['id']]);
    $orders=$stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e){ $orders=[]; }

// Cancel order
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['cancel_order'])) {
    $oid=(int)$_POST['order_id'];
    try {
        $stmt=$pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND user_id=? AND status='pending'");
        $stmt->execute([$oid,$_SESSION['user']['id']]);
    } catch(PDOException $e){}
    header('Location: /orders.php'); exit;
}

$pageTitle='My Orders — FreshCart';
require_once __DIR__.'/includes/header.php';
?>
<div class="container page-enter">
  <div class="profile-layout" style="padding-top:28px">
    <?php include __DIR__.'/includes/profile_sidebar.php'; ?>
    <div>
      <h2 style="font-family:var(--font-head);font-size:1.4rem;font-weight:800;margin-bottom:20px">My Orders</h2>
      <?php if(empty($orders)): ?>
        <div class="empty-state">
          <div class="empty-icon">📦</div>
          <div class="empty-title">No orders yet</div>
          <div class="empty-sub">Your orders will appear here after you shop.</div>
          <a href="/index.php" class="btn btn-primary btn-md btn-pill">Start Shopping</a>
        </div>
      <?php else: ?>
        <?php foreach($orders as $o): ?>
        <div style="background:var(--bg-card);border:1.5px solid var(--border);border-radius:var(--radius);padding:18px 20px;margin-bottom:14px;transition:var(--transition);" onmouseover="this.style.boxShadow='var(--shadow)'" onmouseout="this.style.boxShadow=''">
          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:10px">
            <div>
              <div style="font-family:var(--font-head);font-weight:700;font-size:.95rem">Order #FC-<?=str_pad($o['id'],5,'0',STR_PAD_LEFT)?></div>
              <div style="font-size:.78rem;color:var(--subtle)"><?=date('d M Y, h:i A',strtotime($o['created_at']))?></div>
            </div>
            <div style="display:flex;align-items:center;gap:10px">
              <span class="status-badge status-<?=$o['status']?>"><?=ucfirst($o['status'])?></span>
              <span style="font-family:var(--font-head);font-size:1rem;font-weight:800;color:var(--green)">₹<?=number_format($o['total'],2)?></span>
            </div>
          </div>
          <div style="font-size:.82rem;color:var(--muted);margin-bottom:12px">
            📍 <?=htmlspecialchars($o['city'])?> &nbsp;·&nbsp; 💳 <?=strtoupper($o['payment_method'])?>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="/order_detail.php?id=<?=$o['id']?>" class="btn btn-ghost btn-sm btn-pill">View Details</a>
            <a href="/track_order.php?id=<?=$o['id']?>" class="btn btn-outline btn-sm btn-pill">Track Order</a>
            <?php if($o['status']==='pending'): ?>
            <form method="POST" style="display:inline">
              <input type="hidden" name="order_id" value="<?=$o['id']?>">
              <button type="submit" name="cancel_order" class="btn btn-danger btn-sm btn-pill"
                      onclick="return confirm('Cancel this order?')">Cancel Order</button>
            </form>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
