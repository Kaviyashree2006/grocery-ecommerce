<?php
if (session_status()===PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php'); exit; }
require_once __DIR__.'/config/database.php';

$orderId=(int)($_GET['order_id']??0);
if (!$orderId) { header('Location: /index.php'); exit; }

try {
    $stmt=$pdo->prepare("SELECT * FROM orders WHERE id=? AND user_id=? LIMIT 1");
    $stmt->execute([$orderId,$_SESSION['user']['id']]);
    $order=$stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e){ $order=null; }
if (!$order) { header('Location: /index.php'); exit; }

try {
    $stmt=$pdo->prepare("SELECT oi.*,p.name,p.image FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?");
    $stmt->execute([$orderId]);
    $items=$stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e){ $items=[]; }

$pageTitle="Order #$orderId Confirmed — FreshCart";
require_once __DIR__.'/includes/header.php';
?>
<div class="container page-enter">
  <div class="success-wrap">
    <div class="success-icon">✓</div>
    <div class="success-title">Order Placed Successfully!</div>
    <div class="success-sub">Thank you, <?=htmlspecialchars(strtok($order['customer_name'],' '))?>! Your order has been confirmed and will be delivered soon.</div>
    <div class="order-id-badge">Order #FC-<?=str_pad($orderId,5,'0',STR_PAD_LEFT)?></div>

    <!-- Timeline -->
    <div class="order-timeline">
      <?php $steps=[['icon'=>'📋','label'=>'Placed'],['icon'=>'✅','label'=>'Confirmed'],['icon'=>'🔄','label'=>'Processing'],['icon'=>'🚚','label'=>'Shipped'],['icon'=>'🎉','label'=>'Delivered']];
      foreach($steps as $i=>$step): ?>
      <div class="timeline-step <?=$i<=1?'done':($i==2?'current':'')?>">
        <div class="timeline-dot"><?=$step['icon']?></div>
        <div class="timeline-label"><?=$step['label']?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Items table -->
    <table style="width:100%;border-collapse:collapse;margin-bottom:20px;font-size:.88rem;text-align:left">
      <thead><tr style="background:var(--bg);border-bottom:1px solid var(--border)">
        <th style="padding:10px">Item</th><th style="padding:10px">Qty</th><th style="padding:10px">Price</th>
      </tr></thead>
      <tbody>
        <?php foreach($items as $item): ?>
        <tr style="border-bottom:1px solid var(--border)">
          <td style="padding:10px"><?=htmlspecialchars($item['name'])?></td>
          <td style="padding:10px"><?=$item['quantity']?></td>
          <td style="padding:10px;color:var(--green);font-weight:600">₹<?=number_format($item['price']*$item['quantity'],2)?></td>
        </tr>
        <?php endforeach; ?>
        <tr><td colspan="2" style="padding:10px;text-align:right;font-weight:600">Total</td><td style="padding:10px;color:var(--green);font-size:1rem;font-weight:800">₹<?=number_format($order['total'],2)?></td></tr>
      </tbody>
    </table>

    <div style="font-size:.84rem;color:var(--muted);margin-bottom:20px">
      📱 Payment: <?=strtoupper($order['payment_method'])?> &nbsp;|&nbsp;
      📍 <?=htmlspecialchars($order['city'])?> &nbsp;|&nbsp;
      📅 Est. delivery: <?=date('D, d M Y',strtotime('+2 days'))?>
    </div>

    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
      <a href="/index.php"  class="btn btn-primary btn-md btn-pill">Continue Shopping</a>
      <a href="/orders.php" class="btn btn-outline btn-md btn-pill">View My Orders</a>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
