<?php
// track_order.php
require_once __DIR__.'/config/database.php';
$orderId=(int)($_GET['id']??0);
$order=null;
if ($orderId>0) {
    try { $stmt=$pdo->prepare("SELECT * FROM orders WHERE id=? LIMIT 1"); $stmt->execute([$orderId]); $order=$stmt->fetch(PDO::FETCH_ASSOC); } catch(PDOException $e){}
}
$pageTitle='Track Order — FreshCart';
require_once __DIR__.'/includes/header.php';
$statusSteps=['pending','confirmed','processing','shipped','delivered'];
$currentStep=$order?array_search($order['status'],$statusSteps):false;
?>
<div class="container page-enter" style="max-width:700px">
  <div style="padding:40px 0 0;text-align:center">
    <h1 style="font-family:var(--font-head);font-size:1.8rem;font-weight:800;margin-bottom:6px">Track Your Order</h1>
    <p style="color:var(--muted);margin-bottom:28px">Enter your order ID to see real-time status</p>
    <form method="GET" style="display:flex;gap:10px;max-width:400px;margin:0 auto 32px">
      <input type="number" name="id" class="form-input" placeholder="Order ID (e.g. 42)" value="<?=$orderId?$orderId:''?>" required>
      <button type="submit" class="btn btn-primary btn-md btn-pill" style="white-space:nowrap">Track →</button>
    </form>
  </div>
  <?php if ($orderId && !$order): ?>
    <div class="alert alert-error">Order not found. Check your order ID and try again.</div>
  <?php elseif($order): ?>
    <div style="background:var(--bg-card);border:1.5px solid var(--border);border-radius:var(--radius-lg);padding:28px;margin-bottom:24px">
      <div style="display:flex;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
        <div>
          <div style="font-family:var(--font-head);font-weight:800;font-size:1.1rem">Order #FC-<?=str_pad($order['id'],5,'0',STR_PAD_LEFT)?></div>
          <div style="font-size:.8rem;color:var(--subtle)"><?=date('d M Y, h:i A',strtotime($order['created_at']))?></div>
        </div>
        <span class="status-badge status-<?=$order['status']?>" style="padding:6px 16px;font-size:.82rem"><?=ucfirst($order['status'])?></span>
      </div>
      <div class="order-timeline">
        <?php $icons=['📋','✅','🔄','🚚','🎉']; $labels=['Order Placed','Confirmed','Processing','Shipped','Delivered'];
        foreach($statusSteps as $i=>$s):
          $cls=$currentStep!==false?($i<$currentStep?'done':($i===$currentStep?'current':'')):''; ?>
        <div class="timeline-step <?=$cls?>">
          <div class="timeline-dot"><?=$icons[$i]?></div>
          <div class="timeline-label"><?=$labels[$i]?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <div style="font-size:.84rem;color:var(--muted);margin-top:16px;text-align:center">
        📍 Delivering to: <?=htmlspecialchars($order['city'])?> — <?=htmlspecialchars($order['pincode'])?>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
