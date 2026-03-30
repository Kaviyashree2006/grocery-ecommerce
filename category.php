<?php
require_once __DIR__ . '/config/database.php';

// ── Get slug ───────────────────────────────────────────────
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
if (empty($slug)) { header('Location: /index.php'); exit; }

// ── Fetch category ─────────────────────────────────────────
try {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ? LIMIT 1");
    $stmt->execute([$slug]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $category = null; }

if (!$category) {
    http_response_code(404);
    require_once __DIR__ . '/404.php'; exit;
}

// ── Sort & filter ──────────────────────────────────────────
$sort         = $_GET['sort']     ?? 'featured';
$inStockOnly  = isset($_GET['instock']);
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 8;
$offset       = ($page - 1) * $perPage;

$sortMap = [
    'featured'   => 'p.featured DESC, p.created_at DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'newest'     => 'p.created_at DESC',
];
$orderBy = $sortMap[$sort] ?? $sortMap['featured'];

$stockWhere = $inStockOnly ? 'AND p.stock > 0' : '';

// ── Fetch products ─────────────────────────────────────────
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as cat_name, c.slug as cat_slug
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.category_id = ? $stockWhere
        ORDER BY $orderBy
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute([$category['id']]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Total count for pagination
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE p.category_id = ? $stockWhere");
    $countStmt->execute([$category['id']]);
    $totalProducts = (int)$countStmt->fetchColumn();
    $totalPages    = ceil($totalProducts / $perPage);
} catch (PDOException $e) { $products = []; $totalPages = 1; $totalProducts = 0; }

// ── Wishlisted IDs ─────────────────────────────────────────
$wishlisted = [];
if (isset($_SESSION['user'])) {
    try {
        $ws = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
        $ws->execute([$_SESSION['user']['id']]);
        $wishlisted = $ws->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {}
}

$pageTitle = htmlspecialchars($category['name']) . ' — FreshCart';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container page-enter">

  <!-- Breadcrumb -->
  <div class="breadcrumb" style="padding-top:24px">
    <a href="/index.php">Home</a>
    <span class="sep">/</span>
    <span class="current"><?= htmlspecialchars($category['name']) ?></span>
  </div>

  <!-- Category Banner -->
  <div class="category-banner" style="background:<?= htmlspecialchars($category['bg_color'] ?? 'linear-gradient(135deg,#1a7a3c,#1DB954)') ?>">
    <div>
      <div class="cb-eyebrow">CATEGORY</div>
      <div class="cb-title"><?= htmlspecialchars($category['icon'] ?? '') ?> <?= htmlspecialchars($category['name']) ?></div>
      <div class="cb-sub">Farm-fresh · Free delivery above ₹499 · Same-day delivery</div>
    </div>
    <div class="cb-stat">
      <div class="cb-count"><?= $totalProducts ?></div>
      <div class="cb-label">products</div>
    </div>
  </div>

  <!-- Filter & Sort Bar -->
  <div class="filter-sort-bar">
    <div class="filter-chips">
      <a href="?slug=<?= urlencode($slug) ?>&sort=<?= $sort ?>"
         class="filter-chip <?= !$inStockOnly ? 'active' : '' ?>">All</a>
      <a href="?slug=<?= urlencode($slug) ?>&sort=<?= $sort ?>&instock=1"
         class="filter-chip <?= $inStockOnly ? 'active' : '' ?>">In Stock Only</a>
    </div>
    <select class="sort-select" data-auto-submit onchange="
      const url=new URL(window.location);
      url.searchParams.set('sort',this.value);
      window.location=url;">
      <option value="featured"   <?= $sort==='featured'   ?'selected':'' ?>>Featured</option>
      <option value="price_asc"  <?= $sort==='price_asc'  ?'selected':'' ?>>Price: Low → High</option>
      <option value="price_desc" <?= $sort==='price_desc' ?'selected':'' ?>>Price: High → Low</option>
      <option value="newest"     <?= $sort==='newest'     ?'selected':'' ?>>Newest First</option>
    </select>
  </div>

  <!-- Products Grid -->
  <?php if (empty($products)): ?>
    <div class="empty-state">
      <div class="empty-icon"><?= htmlspecialchars($category['icon'] ?? '🛒') ?></div>
      <div class="empty-title">No products in this category yet</div>
      <div class="empty-sub">Check back soon or browse other categories.</div>
      <a href="/index.php" class="btn btn-primary btn-md btn-pill">Back to Home</a>
    </div>
  <?php else: ?>
    <div class="products-grid stagger-children">
      <?php foreach ($products as $p): ?>
        <?php include __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
        <a href="?slug=<?= urlencode($slug) ?>&page=<?= $page-1 ?>&sort=<?= $sort ?>" class="page-btn">&#8249;</a>
      <?php endif; ?>
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?slug=<?= urlencode($slug) ?>&page=<?= $i ?>&sort=<?= $sort ?>"
           class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
      <?php endfor; ?>
      <?php if ($page < $totalPages): ?>
        <a href="?slug=<?= urlencode($slug) ?>&page=<?= $page+1 ?>&sort=<?= $sort ?>" class="page-btn">&#8250;</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
