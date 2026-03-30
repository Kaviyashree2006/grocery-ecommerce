<?php
require_once __DIR__.'/config/database.php';
$q    = trim($_GET['q'] ?? '');
$sort = $_GET['sort'] ?? 'featured';
$page = max(1,(int)($_GET['page'] ?? 1));
$perPage = 8; $offset = ($page-1)*$perPage;
$sortMap = ['featured'=>'p.featured DESC,p.created_at DESC','price_asc'=>'p.price ASC','price_desc'=>'p.price DESC','newest'=>'p.created_at DESC'];
$orderBy = $sortMap[$sort] ?? $sortMap['featured'];

$products = []; $totalProducts = 0;
if (!empty($q)) {
    try {
        $like = "%$q%";
        $stmt = $pdo->prepare("SELECT p.*,c.name as cat_name,c.slug as cat_slug FROM products p JOIN categories c ON c.id=p.category_id WHERE (p.name LIKE ? OR p.description LIKE ?) ORDER BY $orderBy LIMIT $perPage OFFSET $offset");
        $stmt->execute([$like,$like]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE p.name LIKE ? OR p.description LIKE ?");
        $countStmt->execute([$like,$like]);
        $totalProducts = (int)$countStmt->fetchColumn();
        $totalPages = ceil($totalProducts/$perPage);
    } catch (PDOException $e) {}
}

$wishlisted = [];
if (isset($_SESSION['user'])) {
    try { $ws=$pdo->prepare("SELECT product_id FROM wishlist WHERE user_id=?"); $ws->execute([$_SESSION['user']['id']]); $wishlisted=$ws->fetchAll(PDO::FETCH_COLUMN); } catch(PDOException $e){}
}
$pageTitle = $q ? "Search: ".htmlspecialchars($q)." — FreshCart" : 'Search — FreshCart';
require_once __DIR__.'/includes/header.php';
?>
<div class="container page-enter">
  <div class="page-section" style="padding-bottom:0">
    <div class="search-hero">
      <div class="search-hero-title">🔍 Search Products</div>
      <div class="search-bar">
        <form method="GET">
          <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search vegetables, fruits, snacks..." autofocus>
          <button type="submit">Search</button>
        </form>
      </div>
    </div>
  </div>
  <?php if (!empty($q)): ?>
  <div class="page-section">
    <div class="filter-sort-bar">
      <div class="search-results-count">
        <?php if ($totalProducts > 0): ?>
          Showing <strong><?= $totalProducts ?></strong> results for "<strong><?= htmlspecialchars($q) ?></strong>"
        <?php else: ?>
          No results for "<strong><?= htmlspecialchars($q) ?></strong>"
        <?php endif; ?>
      </div>
      <select class="sort-select" onchange="const u=new URL(window.location);u.searchParams.set('sort',this.value);window.location=u;">
        <option value="featured"   <?= $sort==='featured'  ?'selected':'' ?>>Featured</option>
        <option value="price_asc"  <?= $sort==='price_asc' ?'selected':'' ?>>Price: Low → High</option>
        <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price: High → Low</option>
        <option value="newest"     <?= $sort==='newest'    ?'selected':'' ?>>Newest</option>
      </select>
    </div>
    <?php if (empty($products)): ?>
      <div class="empty-state">
        <div class="empty-icon">🔍</div>
        <div class="empty-title">No products found</div>
        <div class="empty-sub">Try a different keyword or browse our categories.</div>
        <a href="/index.php" class="btn btn-primary btn-md btn-pill">Browse All</a>
      </div>
    <?php else: ?>
      <div class="products-grid stagger-children">
        <?php foreach($products as $p): ?><?php include __DIR__.'/includes/product_card.php'; ?><?php endforeach; ?>
      </div>
      <?php if (!empty($totalPages) && $totalPages>1): ?>
      <div class="pagination">
        <?php if($page>1): ?><a href="?q=<?=urlencode($q)?>&page=<?=$page-1?>&sort=<?=$sort?>" class="page-btn">&#8249;</a><?php endif; ?>
        <?php for($i=1;$i<=$totalPages;$i++): ?><a href="?q=<?=urlencode($q)?>&page=<?=$i?>&sort=<?=$sort?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a><?php endfor; ?>
        <?php if($page<$totalPages): ?><a href="?q=<?=urlencode($q)?>&page=<?=$page+1?>&sort=<?=$sort?>" class="page-btn">&#8250;</a><?php endif; ?>
      </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
