<?php
/**
 * ajax/apply_coupon.php
 * Validates and applies a coupon code to the cart.
 * Expects POST: code (string)
 * Returns JSON: { success, message, discount, subtotal, tax, total }
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';

// ── Input ──────────────────────────────────────────────────
$code = isset($_POST['code']) ? strtoupper(trim($_POST['code'])) : '';

if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a coupon code.']);
    exit;
}

// ── Cart must not be empty ─────────────────────────────────
if (empty($_SESSION['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Your cart is empty.']);
    exit;
}

// ── Fetch coupon from DB ───────────────────────────────────
try {
    $stmt = $pdo->prepare("
        SELECT * FROM coupons
        WHERE code = ?
          AND is_active = 1
          AND (expires_at IS NULL OR expires_at >= NOW())
          AND (max_uses = 0 OR used_count < max_uses)
        LIMIT 1
    ");
    $stmt->execute([$code]);
    $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    exit;
}

if (!$coupon) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon code.']);
    exit;
}

// ── Calculate cart subtotal ────────────────────────────────
$ids          = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));

$stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);
$prices = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$subtotal = 0;
foreach ($_SESSION['cart'] as $pid => $qty) {
    if (isset($prices[$pid])) {
        $subtotal += $prices[$pid] * $qty;
    }
}

// ── Check minimum order requirement ───────────────────────
if ($coupon['min_order'] > 0 && $subtotal < $coupon['min_order']) {
    echo json_encode([
        'success' => false,
        'message' => "This coupon requires a minimum order of ₹{$coupon['min_order']}."
    ]);
    exit;
}

// ── Calculate discount ─────────────────────────────────────
if ($coupon['discount_type'] === 'percent') {
    $discount = round($subtotal * ($coupon['discount_value'] / 100), 2);
} else {
    // Fixed amount
    $discount = min((float)$coupon['discount_value'], $subtotal);
}

// ── Store coupon in session ────────────────────────────────
$_SESSION['coupon_code']     = $code;
$_SESSION['coupon_discount'] = $discount;

// ── Recalculate totals ─────────────────────────────────────
$afterDiscount = max(0, $subtotal - $discount);
$tax           = round($afterDiscount * 0.05, 2);
$total         = round($afterDiscount + $tax, 2);

$cartCount = array_sum($_SESSION['cart']);

// ── Format discount label ──────────────────────────────────
$discountLabel = $coupon['discount_type'] === 'percent'
    ? "{$coupon['discount_value']}% off"
    : "₹{$coupon['discount_value']} off";

echo json_encode([
    'success'   => true,
    'message'   => "Coupon applied! You saved ₹" . number_format($discount, 2) . " ({$discountLabel})",
    'discount'  => number_format($discount,  2),
    'subtotal'  => number_format($subtotal,  2),
    'tax'       => number_format($tax,       2),
    'total'     => number_format($total,     2),
    'cartCount' => $cartCount
]);
