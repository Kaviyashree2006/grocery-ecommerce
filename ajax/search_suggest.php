<?php
/**
 * ajax/search_suggest.php
 * Returns product name suggestions for the search bar autocomplete.
 * Expects GET: q (string)
 * Returns JSON: array of { id, name, category, price, image }
 */

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.price, p.image, c.name as category
        FROM   products p
        JOIN   categories c ON c.id = p.category_id
        WHERE  p.name LIKE ? AND p.stock > 0
        ORDER  BY p.featured DESC, p.name ASC
        LIMIT  6
    ");
    $stmt->execute(['%' . $q . '%']);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $out = [];
    foreach ($results as $r) {
        $out[] = [
            'id'       => (int)$r['id'],
            'name'     => htmlspecialchars($r['name']),
            'category' => htmlspecialchars($r['category']),
            'price'    => '₹' . number_format($r['price'], 2),
            'image'    => !empty($r['image']) ? '/assets/images/products/' . htmlspecialchars($r['image']) : '',
            'url'      => '/product.php?id=' . $r['id'],
        ];
    }
    echo json_encode($out);
} catch (PDOException $e) {
    echo json_encode([]);
}
