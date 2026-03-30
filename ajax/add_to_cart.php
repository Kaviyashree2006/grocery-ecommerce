<?php
/**
 * ajax/add_to_cart.php
 * Adds a product to the session cart.
 * Expects POST: product_id (int), qty (int)
 * Returns JSON: { success, cartCount, message }
 */

header('Content-Type: application/json');

// ── Only allow POST ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// ── Start session ──────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) session_start();

// ── Database ───────────────────────────────────────────────
require_once __DIR__ . '/../config/database.php';

// ── Sanitise inputs ────────────────────────────────────────
$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$qty       = isset($_POST['qty'])        ? (int)$_POST['qty']        : 1;

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product.']);
    exit;
}
if ($qty < 1) $qty = 1;
if ($qty > 100) $qty = 100;

// ── Fetch product from DB (verify it exists + check stock) ─
try {
    $stmt = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = ? LIMIT 1');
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

if ($product['stock'] <= 0) {
    echo json_encode(['success' => false, 'message' => 'Sorry, this item is out of stock.']);
    exit;
}

// ── Initialise cart session if needed ─────────────────────
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ── Calculate how much is already in cart ─────────────────
$currentQty = isset($_SESSION['cart'][$productId]) ? (int)$_SESSION['cart'][$productId] : 0;
$newQty     = $currentQty + $qty;

// ── Enforce stock limit ────────────────────────────────────
if ($newQty > $product['stock']) {
    $available = $product['stock'] - $currentQty;
    if ($available <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'You already have the maximum available quantity in your cart.'
        ]);
        exit;
    }
    $newQty = $product['stock'];
    echo json_encode([
        'success'   => true,
        'cartCount' => cartCount(),
        'message'   => "Only {$product['stock']} available — added what we could!"
    ]);
    // Still update and return below
}

// ── Update cart ────────────────────────────────────────────
$_SESSION['cart'][$productId] = $newQty;

// ── Calculate total cart count ─────────────────────────────
function cartCount(): int {
    $count = 0;
    foreach ($_SESSION['cart'] as $q) $count += (int)$q;
    return $count;
}

echo json_encode([
    'success'   => true,
    'cartCount' => cartCount(),
    'message'   => htmlspecialchars($product['name']) . ' added to cart!'
]);
