<?php
/**
 * ajax/update_cart.php
 * Updates the quantity of a product in the session cart.
 * Expects POST: product_id (int), qty (int)
 * Returns JSON: { success, cartCount, lineTotal, subtotal, tax, discount, total }
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';

// ── Inputs ─────────────────────────────────────────────────
$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$qty       = isset($_POST['qty'])        ? (int)$_POST['qty']        : 0;

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product.']);
    exit;
}

// ── Remove if qty <= 0 ─────────────────────────────────────
if ($qty <= 0) {
    unset($_SESSION['cart'][$productId]);
    echo json_encode(array_merge(['success' => true], calcTotals($pdo)));
    exit;
}

// ── Verify product + stock ─────────────────────────────────
try {
    $stmt = $pdo->prepare('SELECT id, price, stock FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    exit;
}

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found.']);
    exit;
}

// ── Clamp to available stock ───────────────────────────────
if ($qty > $product['stock']) $qty = (int)$product['stock'];

// ── Update session ─────────────────────────────────────────
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
$_SESSION['cart'][$productId] = $qty;

// ── Calculate line total ───────────────────────────────────
$lineTotal = round($product['price'] * $qty, 2);

// ── Calculate all totals ───────────────────────────────────
$totals = calcTotals($pdo);

echo json_encode(array_merge([
    'success'   => true,
    'lineTotal' => number_format($lineTotal, 2)
], $totals));

// ─────────────────────────────────────────────────────────
function calcTotals(PDO $pdo): array {
    if (empty($_SESSION['cart'])) {
        return [
            'cartCount' => 0,
            'subtotal'  => '0.00',
            'discount'  => '0.00',
            'tax'       => '0.00',
            'total'     => '0.00'
        ];
    }

    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $prices = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // [id => price]

    $subtotal  = 0;
    $cartCount = 0;
    foreach ($_SESSION['cart'] as $pid => $qty) {
        if (isset($prices[$pid])) {
            $subtotal  += $prices[$pid] * $qty;
            $cartCount += $qty;
        }
    }

    // Apply stored coupon discount if any
    $discount = isset($_SESSION['coupon_discount']) ? (float)$_SESSION['coupon_discount'] : 0.0;
    $afterDiscount = max(0, $subtotal - $discount);
    $tax   = round($afterDiscount * 0.05, 2);  // 5% GST
    $total = round($afterDiscount + $tax, 2);

    return [
        'cartCount' => $cartCount,
        'subtotal'  => number_format($subtotal,  2),
        'discount'  => number_format($discount,  2),
        'tax'       => number_format($tax,       2),
        'total'     => number_format($total,     2)
    ];
}
