<?php
// order_detail.php
if (session_status()===PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php'); exit; }
require_once __DIR__.'/config/database.php';

$id=(int)($_GET['id']??0);
try {
    $stmt=$pdo->prepare("SELECT * FROM orders WHERE id=? AND user_id=? LIMIT 1");
    $stmt->execute([$id,$_SESSION['user']['id']]);
    $order=$stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e){ $order=null; }
if (!$order) { header('Location: /orders.php'); exit; }

try {
    $stmt=$pdo->prepare("SELECT oi.*,p.name,p.image,c.name as cat_name FROM order_items oi JOIN products p ON p.id=oi.product_id JOIN categories c ON c.id=p.category_id WHERE oi.order_id=?");
    $stmt->execute([$id]);
    $items=$stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e){ $items=[]; }

$pageTitle="Order #$id — FreshCart";
require_once __DIR__.'/includes/header.php';
?>
<div class="container page-enter">
  <div style="padding-top:28px">
    <div class="breadcrumb"><a href="/index.php">Home</a><span class="sep">/</span><a href="/orders.php">My Orders</a><span class="sep">/</span><span class="current">Order #<?=str_pad($id,5,'0',STR_PAD_LEFT)?></span></div>
  </div>
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:10px">
    <h1 style="font-family:var(--font-head);font-size:1.5rem;font-weight:800">Order #FC-<?=str_pad($id,5,'0',STR_PAD_LEFT)?></h1>
    <span class="status-badge status-<?=$order['status']?>" style="font-size:.82rem;padding:5px 14px"><?=ucfirst($order['status'])?></span>
  </div>
  <div style="display:grid;grid-template-columns:1fr 280px;gap:20px">
    <div>
      <div style="background:var(--bg-card);border:1.5px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:16px">
        <div style="padding:14px 18px;border-bottom:1px solid var(--border);font-family:var(--font-head);font-weight:700">Order Items</div>
        <table style="width:100%;border-collapse:collapse">
          <thead><tr style="background:var(--bg)"><th style="padding:10px 18px;font-size:.76rem;font-weight:600;color:var(--muted);text-align:left">Product</th><th style="padding:10px 18px;font-size:.76rem;font-weight:600;color:var(--muted)">Qty</th><th style="padding:10px 18px;font-size:.76rem;font-weight:600;color:var(--muted)">Price</th><th style="padding:10px 18px;font-size:.76rem;font-weight:600;color:var(--muted)">Total</th></tr></thead>
          <tbody>
          <?php foreach($items as $item): ?>
          <tr style="border-bottom:1px solid var(--border)">
            <td style="padding:12px 18px"><div style="display:flex;align-items:center;gap:10px">
              <?php if(!empty($item['image'])): ?><img src="/assets/images/products/<?=htmlspecialchars($item['image'])?>" style="width:44px;height:44px;border-radius:8px;object-fit:cover"><?php else: ?><div style="width:44px;height:44px;background:var(--bg);border:1.5px dashed var(--border);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.6rem;color:var(--subtle)">No img</div><?php endif; ?>
              <div><div style="font-weight:600;font-size:.88rem"><?=htmlspecialchars($item['name'])?></div><div style="font-size:.74rem;color:var(--subtle)"><?=htmlspecialchars($item['cat_name'])?></div></div>
            </div></td>
            <td style="padding:12px 18px;text-align:center"><?=$item['quantity']?></td>
            <td style="padding:12px 18px;text-align:center;color:var(--muted)">₹<?=number_format($item['price'],2)?></td>
            <td style="padding:12px 18px;text-align:center;color:var(--green);font-weight:700">₹<?=number_format($item['price']*$item['quantity'],2)?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div>
      <div style="background:var(--bg-card);border:1.5px solid var(--border);border-radius:var(--radius);padding:18px;margin-bottom:14px">
        <div style="font-family:var(--font-head);font-weight:700;margin-bottom:12px">Order Summary</div>
        <div style="font-size:.84rem;display:flex;flex-direction:column;gap:7px">
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Subtotal</span><span>₹<?=number_format($order['subtotal'],2)?></span></div>
          <?php if($order['discount']>0): ?><div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Discount</span><span style="color:var(--red)">−₹<?=number_format($order['discount'],2)?></span></div><?php endif; ?>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted)">Tax</span><span>₹<?=number_format($order['tax'],2)?></span></div>
          <div style="border-top:1px solid var(--border);padding-top:7px;display:flex;justify-content:space-between;font-family:var(--font-head);font-weight:800"><span>Total</span><span style="color:var(--green)">₹<?=number_format($order['total'],2)?></span></div>
        </div>
      </div>
      <div style="background:var(--bg-card);border:1.5px solid var(--border);border-radius:var(--radius);padding:18px">
        <div style="font-family:var(--font-head);font-weight:700;margin-bottom:12px">Delivery Info</div>
        <div style="font-size:.84rem;color:var(--muted);line-height:1.8">
          <div>👤 <?=htmlspecialchars($order['customer_name'])?></div>
          <div>📧 <?=htmlspecialchars($order['email'])?></div>
          <div>📞 <?=htmlspecialchars($order['phone'])?></div>
          <div>📍 <?=htmlspecialchars($order['address'])?>, <?=htmlspecialchars($order['city'])?> — <?=htmlspecialchars($order['pincode'])?></div>
          <div>💳 <?=strtoupper($order['payment_method'])?></div>
        </div>
      </div>
      <a href="/orders.php" class="btn btn-ghost btn-md btn-pill btn-full" style="display:flex;justify-content:center;margin-top:12px;text-decoration:none">← Back to Orders</a>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
