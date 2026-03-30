<?php
$pageTitle       = 'FreshCart — Fresh Groceries Delivered';
$pageDescription = 'Order fresh vegetables, fruits, beverages, snacks and more. Same-day delivery available.';
require_once __DIR__ . '/includes/header.php';

// ── Fetch hero banners ─────────────────────────────────────
try {
    $banners = $pdo->query("SELECT * FROM banners WHERE is_active=1 ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $banners = []; }

// ── Fallback banners if DB empty ───────────────────────────
if (empty($banners)) {
    $banners = [
        ['title'=>'Fresh','subtitle'=>'Vegetables','eyebrow'=>'Farm Fresh Daily','sub'=>'Straight from farms · Delivered by 8am','cta_text'=>'Shop Vegetables','category_slug'=>'vegetables','bg_color'=>'linear-gradient(135deg,#1a7a3c,#1DB954)','image'=>''],
        ['title'=>'Juicy','subtitle'=>'Fruits','eyebrow'=>'Seasonal Picks','sub'=>'Hand-picked ripeness · Best prices','cta_text'=>'Shop Fruits','category_slug'=>'fruits','bg_color'=>'linear-gradient(135deg,#c2410c,#FF6B35)','image'=>''],
        ['title'=>'Cool','subtitle'=>'Beverages','eyebrow'=>'Stay Refreshed','sub'=>'Juices, teas, coffees & more','cta_text'=>'Shop Beverages','category_slug'=>'beverages','bg_color'=>'linear-gradient(135deg,#0369a1,#00B4D8)','image'=>''],
        ['title'=>'Tasty','subtitle'=>'Snacks','eyebrow'=>'Munch Time','sub'=>'Chips, biscuits & favourites','cta_text'=>'Shop Snacks','category_slug'=>'snacks','bg_color'=>'linear-gradient(135deg,#92400e,#d97706)','image'=>''],
        ['title'=>'Personal','subtitle'=>'Care','eyebrow'=>'Look Good Feel Good','sub'=>'Soaps, shampoos & essentials','cta_text'=>'Shop Care','category_slug'=>'personal-care','bg_color'=>'linear-gradient(135deg,#5b21b6,#7C3AED)','image'=>''],
    ];
}

// ── Fetch categories with product count ───────────────────
try {
    $categories = $pdo->query("
        SELECT c.*, COUNT(p.id) as product_count
        FROM categories c
        LEFT JOIN products p ON p.category_id = c.id
        GROUP BY c.id ORDER BY c.name ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $categories = []; }

// ── Fetch featured products ────────────────────────────────
try {
    $featured = $pdo->query("
        SELECT p.*, c.name as cat_name, c.slug as cat_slug
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.stock > 0
        ORDER BY p.featured DESC, p.created_at DESC
        LIMIT 8
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $featured = []; }

// ── Fetch deals (featured products as deals) ──────────────
try {
    $deals = $pdo->query("
        SELECT p.*, c.name as cat_name, c.slug as cat_slug
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.featured = 1 AND p.stock > 0
        LIMIT 4
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $deals = []; }

// ── Wishlisted product IDs (for heart button state) ───────
$wishlisted = [];
if ($loggedIn) {
    try {
        $ws = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
        $ws->execute([$_SESSION['user']['id']]);
        $wishlisted = $ws->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {}
}
?>

<div class="container page-enter">

  <!-- ── Hero Slider ──────────────────────────────────── -->
  <div class="page-section" style="padding-bottom:0">
    <div class="hero-slider">
      <div class="slider-track" id="sliderTrack">
        <?php foreach ($banners as $b): ?>
        <div class="slide" style="background:<?= htmlspecialchars($b['bg_color']) ?>">
          <div class="slide-content">
            <span class="slide-eyebrow"><?= htmlspecialchars($b['eyebrow'] ?? '') ?></span>
            <div class="slide-title">
              <?= htmlspecialchars($b['title']) ?>
              <strong><?= htmlspecialchars($b['subtitle']) ?></strong>
            </div>
            <div class="slide-sub"><?= htmlspecialchars($b['sub'] ?? '') ?></div>
            <a href="/category.php?slug=<?= urlencode($b['category_slug'] ?? '') ?>"
               class="slide-cta" style="color:<?= htmlspecialchars(explode(',', $b['bg_color'])[0] ?? '#1DB954') ?>">
              <?= htmlspecialchars($b['cta_text'] ?? 'Shop Now') ?> →
            </a>
          </div>
          <div class="slide-image">
            <?php if (!empty($b['image'])): ?>
              <img src="/assets/images/banners/<?= htmlspecialchars($b['image']) ?>"
                   alt="<?= htmlspecialchars($b['subtitle']) ?>">
            <?php else: ?>
              <div class="slide-img-placeholder">
                <span class="ph-icon">🖼</span>
                <span>Add banner image</span>
              </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <button class="slider-btn prev" id="sliderPrev" aria-label="Previous slide">&#8249;</button>
      <button class="slider-btn next" id="sliderNext" aria-label="Next slide">&#8250;</button>
      <div class="slider-dots" id="sliderDots"></div>
    </div>
  </div>

  <!-- ── Categories ───────────────────────────────────── -->
  <section class="page-section">
    <div class="section-header">
      <h2 class="section-title">Shop by Category</h2>
    </div>
    <div class="category-grid stagger-children">
      <?php foreach ($categories as $cat): ?>
      <a href="/category.php?slug=<?= urlencode($cat['slug']) ?>" class="category-card">
        <div class="category-icon-wrap" style="background:<?= htmlspecialchars($cat['bg_color'] ?? '#e8faf0') ?>">
          <span class="category-icon"><?= htmlspecialchars($cat['icon'] ?? '🛒') ?></span>
        </div>
        <div class="category-name"><?= htmlspecialchars($cat['name']) ?></div>
        <div class="category-count"><?= (int)$cat['product_count'] ?> items</div>
      </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ── Featured Products ────────────────────────────── -->
  <section class="page-section">
    <div class="section-header">
      <h2 class="section-title">Featured For You</h2>
      <a href="/search.php" class="section-link">View all →</a>
    </div>
    <?php if (empty($featured)): ?>
      <div class="empty-state">
        <div class="empty-icon">🛒</div>
        <div class="empty-title">No products yet</div>
        <div class="empty-sub">Add products via the admin panel.</div>
      </div>
    <?php else: ?>
    <div class="products-grid stagger-children">
      <?php foreach ($featured as $p): ?>
      <?php include __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- ── Deals Section ────────────────────────────────── -->
  <?php if (!empty($deals)): ?>
  <section class="page-section">
    <div class="section-header">
      <h2 class="section-title">🔥 Today's Deals</h2>
      <a href="/deals.php" class="section-link">See all deals →</a>
    </div>
    <div class="products-grid stagger-children">
      <?php foreach ($deals as $p): ?>
      <?php include __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

</div><!-- /.container -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
