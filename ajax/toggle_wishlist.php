<?php
/**
 * ajax/toggle_wishlist.php
 * Toggles a product in the user's wishlist (requires login).
 * Expects POST: product_id (int)
 * Returns JSON: { success, wishlisted, message } or { redirect }
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (session_status() === PHP_SESSION_NONE) session_start();

// ── Must be logged in ──────────────────────────────────────
if (!isset($_SESSION['user']['id'])) {
    echo json_encode(['success' => false, 'redirect' => true]);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$userId    = (int)$_SESSION['user']['id'];
$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product.']);
    exit;
}

try {
    // ── Check if already wishlisted ────────────────────────
    $stmt = $pdo->prepare('SELECT id FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1');
    $stmt->execute([$userId, $productId]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Remove from wishlist
        $stmt = $pdo->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$userId, $productId]);
        echo json_encode(['success' => true, 'wishlisted' => false, 'message' => 'Removed from wishlist.']);
    } else {
        // Add to wishlist
        $stmt = $pdo->prepare('INSERT INTO wishlist (user_id, product_id, created_at) VALUES (?, ?, NOW())');
        $stmt->execute([$userId, $productId]);
        echo json_encode(['success' => true, 'wishlisted' => true, 'message' => 'Added to wishlist!']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}
