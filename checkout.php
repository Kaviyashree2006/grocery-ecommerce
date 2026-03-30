<?php
if (session_status()===PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php?redirect='.urlencode('/checkout.php')); exit; }
if (empty($_SESSION['cart']))  { header('Location: /cart.php'); exit; }
require_once __DIR__.'/config/database.php';

// ── Fetch cart items + recalculate from DB (never trust session prices) ──
$cartItems=[]; $subtotal=0;
$ids = array_keys($_SESSION['cart']);
$ph  = implode(',',array_fill(0,count($ids),'?'));
try {
    $stmt=$pdo->prepare("SELECT p.*,c.name as cat_name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id IN ($ph)");
    $stmt->execute($ids);
    foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $row['qty']=$_SESSION['cart'][$row['id']];
        $row['line_total']=round($row['price']*$row['qty'],2);
        $subtotal+=$row['line_total'];
        $cartItems[]=$row;
    }
} catch(PDOException $e){ header('Location: /cart.php'); exit; }

$discount=isset($_SESSION['coupon_discount'])?(float)$_SESSION['coupon_discount']:0;
$afterDiscount=max(0,$subtotal-$discount);
$tax=round($afterDiscount*0.05,2);
$delivery=$subtotal>=499?0:40;
$total=round($afterDiscount+$tax+$delivery,2);

$errors=[]; $user=$_SESSION['user'];

// ── Handle POST (place order) ──────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name    = trim($_POST['customer_name'] ?? '');
    $email   = trim($_POST['email']         ?? '');
    $phone   = trim($_POST['phone']         ?? '');
    $address = trim($_POST['address']       ?? '');
    $city    = trim($_POST['city']          ?? '');
    $pincode = trim($_POST['pincode']       ?? '');
    $payment = trim($_POST['payment_method']?? '');

    if (empty($name))    $errors[]='Name is required.';
    if (empty($email) || !filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Valid email required.';
    if (empty($phone))   $errors[]='Phone is required.';
    if (empty($address)) $errors[]='Address is required.';
    if (empty($city))    $errors[]='City is required.';
    if (empty($pincode)) $errors[]='Pincode is required.';
    if (!in_array($payment,['cod','upi','card'])) $errors[]='Select a payment method.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            // Insert order
            $stmt=$pdo->prepare("INSERT INTO orders (user_id,customer_name,email,phone,address,city,pincode,payment_method,coupon_code,subtotal,discount,tax,total,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'pending',NOW())");
            $stmt->execute([$user['id'],$name,$email,$phone,$address,$city,$pincode,$payment,$_SESSION['coupon_code']??null,$subtotal,$discount,$tax,$total]);
            $orderId=$pdo->lastInsertId();
            // Insert order items
            $itemStmt=$pdo->prepare("INSERT INTO order_items (order_id,product_id,quantity,price) VALUES (?,?,?,?)");
            foreach($cartItems as $item) $itemStmt->execute([$orderId,$item['id'],$item['qty'],$item['price']]);
            $pdo->commit();
            // Clear cart + coupon
            unset($_SESSION['cart'],$_SESSION['coupon_code'],$_SESSION['coupon_discount']);
            header("Location: /order_success.php?order_id=$orderId"); exit;
        } catch(PDOException $e){ $pdo->rollBack(); $errors[]='Order failed. Please try again.'; }
    }
}

// ── Pre-fill from profile ──────────────────────────────────
try {
    $profile=$pdo->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
    $profile->execute([$user['id']]);
    $userProfile=$profile->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e){ $userProfile=[]; }

$pageTitle='Checkout — FreshCart';
require_once __DIR__.'/includes/header.php';
?>
<div class="container page-enter">
  <div style="padding:28px 0 0">
    <div class="breadcrumb">
      <a href="/index.php">Home</a><span class="sep">/</span>
      <a href="/cart.php">Cart</a><span class="sep">/</span>
      <span class="current">Checkout</span>
    </div>
    <h1 style="font-family:var(--font-head);font-size:1.6rem;font-weight:800;margin-bottom:24px">Checkout</h1>
  </div>

  <?php foreach($errors as $e): ?><div class="alert alert-error"><?=$e?></div><?php endforeach; ?>

  <form method="POST" id="checkoutForm" novalidate>
    <input type="hidden" name="payment_method" id="paymentMethodInput" value="">
    <div class="checkout-grid">

      <!-- Left: Form -->
      <div>
        <!-- Customer Details -->
        <div class="checkout-section">
          <div class="checkout-section-title">📦 Delivery Details</div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Full Name <span>*</span></label>
              <input type="text" name="customer_name" class="form-input" value="<?=htmlspecialchars($_POST['customer_name']??$userProfile['name']??'')?>" data-required="Name is required" required>
            </div>
            <div class="form-group">
              <label class="form-label">Email <span>*</span></label>
              <input type="email" name="email" class="form-input" value="<?=htmlspecialchars($_POST['email']??$userProfile['email']??'')?>" data-required="Email is required" data-validate="email" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Phone <span>*</span></label>
              <input type="tel" name="phone" class="form-input" value="<?=htmlspecialchars($_POST['phone']??$userProfile['phone']??'')?>" data-required="Phone is required" data-validate="phone" required>
            </div>
            <div class="form-group">
              <label class="form-label">Pincode <span>*</span></label>
              <input type="text" name="pincode" class="form-input" value="<?=htmlspecialchars($_POST['pincode']??'')?>" maxlength="6" data-required="Pincode is required" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Delivery Address <span>*</span></label>
            <textarea name="address" class="form-textarea" rows="2" data-required="Address is required" required><?=htmlspecialchars($_POST['address']??'')?></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">City <span>*</span></label>
            <input type="text" name="city" class="form-input" value="<?=htmlspecialchars($_POST['city']??'')?>" data-required="City is required" required>
          </div>
          <div style="font-size:.82rem;color:var(--green);font-weight:500">📅 Estimated delivery: <?=date('D, d M Y', strtotime('+2 days'))?></div>
        </div>

        <!-- Payment -->
        <div class="checkout-section">
          <div class="checkout-section-title">💳 Payment Method</div>
          <div class="payment-option" data-payment="cod">
            <div class="payment-radio"></div>
            <span class="payment-icon">💵</span>
            <span class="payment-label">Cash on Delivery</span>
          </div>
          <div class="payment-option" data-payment="upi">
            <div class="payment-radio"></div>
            <span class="payment-icon">📱</span>
            <span class="payment-label">UPI Payment</span>
          </div>
          <div class="payment-sub-fields">
            <div class="form-group" style="margin-bottom:0">
              <label class="form-label">UPI ID</label>
              <input type="text" class="form-input" placeholder="yourname@upi">
            </div>
          </div>
          <div class="payment-option" data-payment="card">
            <div class="payment-radio"></div>
            <span class="payment-icon">💳</span>
            <span class="payment-label">Credit / Debit Card</span>
          </div>
          <div class="payment-sub-fields">
            <div class="form-row">
              <div class="form-group"><label class="form-label">Card Number</label><input type="text" class="form-input" placeholder="1234 5678 9012 3456" maxlength="19"></div>
              <div class="form-group"><label class="form-label">Expiry</label><input type="text" class="form-input" placeholder="MM/YY" maxlength="5"></div>
            </div>
            <div class="form-group" style="margin-bottom:0"><label class="form-label">CVV</label><input type="text" class="form-input" placeholder="123" maxlength="3" style="width:100px"></div>
          </div>
        </div>
      </div>

      <!-- Right: Summary -->
      <div class="order-summary-card">
        <div class="os-title">Order Summary</div>
        <?php foreach($cartItems as $item): ?>
        <div class="os-row">
          <span style="display:flex;align-items:center;gap:6px;flex:1;min-width:0">
            <span style="font-size:.8rem;color:var(--subtle);white-space:nowrap"><?=$item['qty']?>×</span>
            <span style="font-size:.84rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=htmlspecialchars($item['name'])?></span>
          </span>
          <span class="os-val" style="flex-shrink:0">₹<?=number_format($item['line_total'],2)?></span>
        </div>
        <?php endforeach; ?>
        <div class="os-divider"></div>
        <div class="os-row"><span>Subtotal</span><span class="os-val">₹<?=number_format($subtotal,2)?></span></div>
        <?php if($discount>0): ?><div class="os-row"><span>Discount</span><span class="discount">−₹<?=number_format($discount,2)?></span></div><?php endif; ?>
        <div class="os-row"><span>Tax (5%)</span><span class="os-val">₹<?=number_format($tax,2)?></span></div>
        <div class="os-row"><span>Delivery</span><span class="<?=$delivery===0?'free':'os-val'?>"><?=$delivery===0?'FREE':'₹'.$delivery?></span></div>
        <div class="os-divider"></div>
        <div class="os-total-row"><span>Total</span><span class="total-price">₹<?=number_format($total,2)?></span></div>
        <button type="submit" class="btn btn-primary btn-full btn-lg btn-pill" style="margin-top:4px">Place Order →</button>
        <div style="font-size:.74rem;color:var(--subtle);text-align:center;margin-top:10px">🔒 Secure checkout. Your data is safe.</div>
      </div>

    </div>
  </form>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
