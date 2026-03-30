<?php
/**
 * admin/ajax/update_order_status.php
 * Updates order status via AJAX from admin orders page.
 * Expects POST: order_id, status
 * Returns JSON: { success, message }
 */

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();

// Must be admin
if (!isset($_SESSION['admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

require_once __DIR__ . '/../../config/database.php';

$orderId = (int)($_POST['order_id'] ?? 0);
$status  = trim($_POST['status']    ?? '');
$allowed = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];

if ($orderId <= 0 || !in_array($status, $allowed)) {
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $orderId]);
    echo json_encode([
        'success' => true,
        'message' => "Order #$orderId updated to $status"
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}
