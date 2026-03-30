<?php
require_once __DIR__.'/config/database.php';
$cartItems = []; $subtotal = 0; $tax = 0; $total = 0; $discount = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    try {
        $stmt = $pdo->prepare("SELECT p.*,c.name as cat_name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id IN ($ph)");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $qty = (int)$_SESSION['cart'][$row['id']];
            $row['qty'] = $qty;
            $row['line_total'] = round($row['price'] * $qty, 2);
            $subtotal += $row['line_total'];
            $cartItems[] = $row;
        }
    } catch (PDOException $e) {}
}

$discount = isset($_SESSION['coupon_discount']) ? (float)$_SESSION['coupon_discount'] : 0;
$afterDiscount = max(0, $subtotal - $discount);
$tax   = round($afterDiscount * 0.05, 2);
$total = round($afterDiscount + $tax, 2);

$pageTitle = 'Your Cart — FreshCart';
require_once __DIR__.'/includes/header.php';
?>
<div class="container page-enter">
  <div style="padding:28px 0 0">
    <div class="breadcrumb">
      <a href="/index.php">Home</a><span class="sep">/</span>
      <span class="current">Cart</span>
    </div>
    <h1 style="font-family:var(--font-head);font-size:1.6rem;font-weight:800;margin-bottom:24px">
      Your Cart <?php if(!empty($cartItems)): ?><span style="font-size:1rem;color:var(--muted);font-weight:400">(<?=count($cartItems)?> items)</span><?php endif; ?>
    </h1>
  </div>

  <?php if (empty($cartItems)): ?>
    <div class="empty-state">
      <div class="empty-icon">🛒</div>
      <div class="empty-title">Your cart is empty</div>
      <div class="empty-sub">Add some fresh products to get started!</div>
      <a href="/index.php" class="btn btn-primary btn-lg btn-pill">Shop Now</a>
    </div>
  <?php else: ?>
  <div class="cart-layout">

    <!-- Items table -->
    <div>
      <div class="cart-table">
        <table>
          <thead><tr>
            <th>Product</th><th>Price</th><th>Quantity</th><th>Total</th><th></th>
          </tr></thead>
          <tbody>
            <?php foreach($cartItems as $item): ?>
            <tr id="cart-row-<?=$item['id']?>">
              <td>
                <div style="display:flex;align-items:center;gap:12px">
                  <?php if(!empty($item['image'])): ?>
                    <img src="/assets/images/products/<?=htmlspecialchars($item['image'])?>" class="cart-item-img" alt="">
                  <?php else: ?>
                    <div class="cart-item-img-placeholder">📷<br>No img</div>
                  <?php endif; ?>
                  <div>
                    <div class="cart-item-name"><?=htmlspecialchars($item['name'])?></div>
                    <div class="cart-item-cat"><?=htmlspecialchars($item['cat_name'])?></div>
                  </div>
                </div>
              </td>
              <td class="cart-item-price">₹<?=number_format($item['price'],2)?></td>
              <td>
                <div class="qty-control" data-product-id="<?=$item['id']?>" data-min="1" data-max="<?=(int)$item['stock']?>" data-mode="cart">
                  <button class="qty-btn qty-minus">−</button>
                  <span class="qty-num"><?=$item['qty']?></span>
                  <button class="qty-btn qty-plus">+</button>
                </div>
              </td>
              <td><span class="cart-item-total" id="line-<?=$item['id']?>">₹<?=number_format($item['line_total'],2)?></span></td>
              <td><button class="cart-remove-btn" data-remove-cart="<?=$item['id']?>" aria-label="Remove">✕</button></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Coupon -->
      <div style="margin-top:16px">
        <?php if(isset($_SESSION['coupon_code'])): ?>
          <div class="coupon-badge">✓ Coupon <strong><?=htmlspecialchars($_SESSION['coupon_code'])?></strong> applied — you saved ₹<?=number_format($discount,2)?></div>
        <?php else: ?>
          <div class="coupon-row">
            <input type="text" id="couponInput" class="form-input" placeholder="COUPON CODE" maxlength="20">
            <button id="applyCouponBtn" class="btn btn-outline btn-md btn-pill">Apply</button>
          </div>
        <?php endif; ?>
      </div>

      <div style="margin-top:16px">
        <a href="/index.php" style="font-size:.88rem;color:var(--green);font-weight:500">← Continue Shopping</a>
      </div>
    </div>

    <!-- Order summary -->
    <div class="order-summary-card">
      <div class="os-title">Order Summary</div>
      <div class="os-row"><span>Subtotal</span><span class="os-val" id="cartSubtotal">₹<?=number_format($subtotal,2)?></span></div>
      <?php if($discount>0): ?>
      <div class="os-row"><span>Discount</span><span class="discount" id="cartDiscount">−₹<?=number_format($discount,2)?></span></div>
      <?php endif; ?>
      <div class="os-row"><span>Tax (5% GST)</span><span class="os-val" id="cartTax">₹<?=number_format($tax,2)?></span></div>
      <div class="os-row"><span>Delivery</span><span class="free"><?=$subtotal>=499?'FREE':'₹40'?></span></div>
      <div class="os-divider"></div>
      <div class="os-total-row"><span>Total</span><span class="total-price" id="cartTotal">₹<?=number_format($total,2)?></span></div>
      <?php if($subtotal>0 && $subtotal<499): ?>
        <div style="font-size:.76rem;color:var(--orange);margin-bottom:12px">Add ₹<?=number_format(499-$subtotal,2)?> more for FREE delivery!</div>
      <?php endif; ?>
      <a href="/checkout.php" class="btn btn-primary btn-full btn-lg btn-pill" style="display:flex;justify-content:center;text-decoration:none">Proceed to Checkout →</a>
    </div>

  </div>
  <?php endif; ?>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
