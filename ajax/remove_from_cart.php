<?php
/**
 * ajax/remove_from_cart.php
 * Removes a product from the session cart.
 * Expects POST: product_id (int)
 * Returns JSON: { success, cartCount, subtotal, discount, tax, total }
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
$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product.']);
    exit;
}

// ── Remove from cart ───────────────────────────────────────
if (isset($_SESSION['cart'][$productId])) {
    unset($_SESSION['cart'][$productId]);
}

// ── Recalculate totals ─────────────────────────────────────
echo json_encode(array_merge(['success' => true], calcTotals($pdo)));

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

    $ids          = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $prices = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $subtotal  = 0;
    $cartCount = 0;
    foreach ($_SESSION['cart'] as $pid => $qty) {
        if (isset($prices[$pid])) {
            $subtotal  += $prices[$pid] * $qty;
            $cartCount += (int)$qty;
        }
    }

    $discount      = isset($_SESSION['coupon_discount']) ? (float)$_SESSION['coupon_discount'] : 0.0;
    $afterDiscount = max(0, $subtotal - $discount);
    $tax           = round($afterDiscount * 0.05, 2);
    $total         = round($afterDiscount + $tax, 2);

    return [
        'cartCount' => $cartCount,
        'subtotal'  => number_format($subtotal,  2),
        'discount'  => number_format($discount,  2),
        'tax'       => number_format($tax,       2),
        'total'     => number_format($total,     2)
    ];
}
