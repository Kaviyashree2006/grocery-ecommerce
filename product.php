<?php
require_once __DIR__ . '/config/database.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: /index.php'); exit; }

try {
    $stmt = $pdo->prepare("SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? LIMIT 1");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $product = null; }

if (!$product) { header('Location: /404.php'); exit; }

// ── Related products ───────────────────────────────────────
try {
    $stmt = $pdo->prepare("SELECT p.*,c.name as cat_name,c.slug as cat_slug FROM products p JOIN categories c ON c.id=p.category_id WHERE p.category_id=? AND p.id!=? AND p.stock>0 ORDER BY p.featured DESC LIMIT 4");
    $stmt->execute([$product['category_id'], $id]);
    $related = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $related = []; }

// ── Reviews ────────────────────────────────────────────────
try {
    $stmt = $pdo->prepare("SELECT r.*,u.name as user_name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? ORDER BY r.created_at DESC LIMIT 10");
    $stmt->execute([$id]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $avgRating = count($reviews) ? round(array_sum(array_column($reviews,'rating'))/count($reviews),1) : 0;
} catch (PDOException $e) { $reviews = []; $avgRating = 0; }

// ── Handle review submit ───────────────────────────────────
$reviewMsg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user'])) {
        header('Location: /login.php?redirect='.urlencode("/product.php?id=$id")); exit;
    }
    $rating  = max(1, min(5, (int)$_POST['rating']));
    $comment = htmlspecialchars(trim($_POST['comment'] ?? ''));
    if (!empty($comment)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO reviews (user_id,product_id,rating,comment,created_at) VALUES (?,?,?,?,NOW())");
            $stmt->execute([$_SESSION['user']['id'], $id, $rating, $comment]);
            header("Location: /product.php?id=$id#reviews"); exit;
        } catch (PDOException $e) { $reviewMsg = 'Could not save review.'; }
    }
}

// ── Wishlisted ─────────────────────────────────────────────
$isWishlisted = false;
if (isset($_SESSION['user'])) {
    try {
        $ws = $pdo->prepare("SELECT id FROM wishlist WHERE user_id=? AND product_id=? LIMIT 1");
        $ws->execute([$_SESSION['user']['id'], $id]);
        $isWishlisted = (bool)$ws->fetch();
    } catch (PDOException $e) {}
}

$stockClass = $product['stock']<=0?'out-stock':($product['stock']<=5?'low-stock':'in-stock');
$stockText  = $product['stock']<=0?'Out of Stock':($product['stock']<=5?"Only {$product['stock']} left!":'In Stock');
$wishlisted = isset($_SESSION['user']) ? [$id => $isWishlisted] : [];

$pageTitle = htmlspecialchars($product['name']).' — FreshCart';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container page-enter">
  <div style="padding-top:24px">
    <div class="breadcrumb">
      <a href="/index.php">Home</a><span class="sep">/</span>
      <a href="/category.php?slug=<?= urlencode($product['cat_slug']) ?>"><?= htmlspecialchars($product['cat_name']) ?></a>
      <span class="sep">/</span>
      <span class="current"><?= htmlspecialchars($product['name']) ?></span>
    </div>
  </div>

  <div class="product-detail-grid">
    <!-- Image -->
    <div class="pd-image-box">
      <?php if (!empty($product['image'])): ?>
        <img src="/assets/images/products/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
      <?php else: ?>
        <div class="pd-img-placeholder">
          <span class="ph-icon">📷</span>
          <span>Product image goes here</span>
          <small style="font-size:.72rem;color:var(--subtle)">Add image via admin panel</small>
        </div>
      <?php endif; ?>
    </div>

    <!-- Info -->
    <div class="pd-info">
      <span class="pd-cat-pill"><?= htmlspecialchars($product['cat_name']) ?></span>
      <h1 class="pd-title"><?= htmlspecialchars($product['name']) ?></h1>
      <div class="pd-price">₹<?= number_format($product['price'],2) ?></div>

      <?php if ($avgRating > 0): ?>
      <div class="product-rating" style="margin-bottom:10px">
        <span class="stars"><?= str_repeat('★', round($avgRating)) ?><?= str_repeat('☆', 5-round($avgRating)) ?></span>
        <span class="rating-count"><?= $avgRating ?> (<?= count($reviews) ?> reviews)</span>
      </div>
      <?php endif; ?>

      <span class="pd-stock-badge <?= $stockClass ?>"><?= $stockText ?></span>
      <div class="pd-description"><?= nl2br(htmlspecialchars($product['description'] ?? 'No description available.')) ?></div>

      <?php if ($product['stock'] > 0): ?>
      <div class="qty-row" style="margin-bottom:16px;display:flex;align-items:center;gap:12px">
        <span style="font-size:.88rem;color:var(--muted)">Quantity:</span>
        <div class="qty-control" data-product-id="<?= $id ?>" data-min="1" data-max="<?= (int)$product['stock'] ?>" data-mode="product">
          <button class="qty-btn qty-minus">−</button>
          <span class="qty-num">1</span>
          <button class="qty-btn qty-plus">+</button>
        </div>
      </div>
      <?php endif; ?>

      <div class="pd-actions-row">
        <?php if ($product['stock'] > 0): ?>
          <button class="btn btn-primary btn-lg btn-pill" data-add-to-cart="<?= $id ?>">
            🛒 Add to Cart
          </button>
        <?php else: ?>
          <button class="btn btn-ghost btn-lg" disabled>Out of Stock</button>
        <?php endif; ?>
        <button class="btn btn-outline btn-lg btn-pill wishlist-btn <?= $isWishlisted?'active':'' ?>"
                data-wishlist="<?= $id ?>" style="position:static;opacity:1;transform:none;width:auto;height:auto;border-radius:50px">
          <?= $isWishlisted?'♥ Wishlisted':'♡ Wishlist' ?>
        </button>
        <a href="/category.php?slug=<?= urlencode($product['cat_slug']) ?>" class="btn btn-ghost btn-lg">← Back</a>
      </div>
    </div>
  </div>

  <!-- Related Products -->
  <?php if (!empty($related)): ?>
  <section class="page-section">
    <div class="section-header">
      <h2 class="section-title">You May Also Like</h2>
    </div>
    <div class="products-grid stagger-children">
      <?php foreach ($related as $p):
        $wishlisted = isset($_SESSION['user']) ? array_map(fn($r)=>$r['id'], $related) : [];
      ?>
        <?php include __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- Reviews -->
  <section class="page-section reviews-section" id="reviews">
    <div class="section-header">
      <h2 class="section-title">Customer Reviews</h2>
    </div>
    <?php if (!empty($reviewMsg)): ?>
      <div class="alert alert-error"><?= $reviewMsg ?></div>
    <?php endif; ?>

    <?php if (empty($reviews)): ?>
      <p style="color:var(--muted);font-size:.9rem;margin-bottom:24px">No reviews yet. Be the first!</p>
    <?php else: ?>
      <?php foreach ($reviews as $r): ?>
      <div class="review-card">
        <div class="review-header">
          <div>
            <span class="reviewer-name"><?= htmlspecialchars($r['user_name']) ?></span>
            <span class="stars" style="margin-left:8px"><?= str_repeat('★',$r['rating']) ?><?= str_repeat('☆',5-$r['rating']) ?></span>
          </div>
          <span class="review-date"><?= date('d M Y', strtotime($r['created_at'])) ?></span>
        </div>
        <div class="review-text"><?= nl2br(htmlspecialchars($r['comment'])) ?></div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <!-- Leave a review -->
    <?php if ($loggedIn): ?>
    <div style="background:var(--bg-card);border:1.5px solid var(--border);border-radius:var(--radius);padding:24px;margin-top:16px">
      <h3 style="font-family:var(--font-head);font-size:1rem;font-weight:800;margin-bottom:16px">Leave a Review</h3>
      <form method="POST">
        <input type="hidden" name="submit_review" value="1">
        <div class="form-group">
          <label class="form-label">Rating</label>
          <select name="rating" class="form-select" style="width:auto">
            <option value="5">★★★★★ Excellent</option>
            <option value="4">★★★★☆ Good</option>
            <option value="3">★★★☆☆ Average</option>
            <option value="2">★★☆☆☆ Poor</option>
            <option value="1">★☆☆☆☆ Terrible</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Your Review</label>
          <textarea name="comment" class="form-textarea" placeholder="Share your experience with this product..." required></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-md btn-pill">Submit Review</button>
      </form>
    </div>
    <?php else: ?>
      <p style="margin-top:16px;font-size:.88rem;color:var(--muted)">
        <a href="/login.php" style="color:var(--green);font-weight:600">Login</a> to leave a review.
      </p>
    <?php endif; ?>
  </section>

</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
