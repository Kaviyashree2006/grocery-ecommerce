<?php
/**
 * includes/product_card.php
 * Reusable product card. Expects $p (product row) and $wishlisted (array of IDs).
 */
$isWishlisted = in_array($p['id'], $wishlisted ?? []);
$stockClass   = $p['stock'] <= 0 ? 'out' : ($p['stock'] <= 5 ? 'low' : 'good');
$stockText    = $p['stock'] <= 0 ? 'Out of stock' : ($p['stock'] <= 5 ? "Only {$p['stock']} left!" : 'In Stock');
?>
<div class="product-card">
  <!-- Image -->
  <div class="product-img-wrap">
    <?php if (!empty($p['image'])): ?>
      <img data-src="/assets/images/products/<?= htmlspecialchars($p['image']) ?>"
           src="/assets/images/placeholder.png"
           alt="<?= htmlspecialchars($p['name']) ?>"
           loading="lazy">
    <?php else: ?>
      <div class="product-img-placeholder">
        <span class="ph-icon">📷</span>
        <span>No image yet</span>
      </div>
    <?php endif; ?>

    <!-- Badges -->
    <div class="product-badges">
      <?php if ($p['featured']): ?><span class="badge badge-featured">Featured</span><?php endif; ?>
      <?php if ($p['stock'] <= 5 && $p['stock'] > 0): ?><span class="badge badge-low">Low Stock</span><?php endif; ?>
      <?php if ($p['stock'] <= 0): ?><span class="badge badge-out">Out of Stock</span><?php endif; ?>
    </div>

    <!-- Wishlist -->
    <button class="wishlist-btn <?= $isWishlisted ? 'active' : '' ?>"
            data-wishlist="<?= (int)$p['id'] ?>"
            aria-label="<?= $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' ?>">
      <?= $isWishlisted ? '♥' : '♡' ?>
    </button>
  </div>

  <!-- Info -->
  <div class="product-info">
    <div class="product-category"><?= htmlspecialchars($p['cat_name'] ?? '') ?></div>
    <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
    <div class="product-price">₹<?= number_format($p['price'], 2) ?></div>
    <div class="product-stock <?= $stockClass ?>"><?= $stockText ?></div>
    <div class="product-actions">
      <?php if ($p['stock'] > 0): ?>
        <button class="btn btn-primary btn-sm btn-pill"
                data-add-to-cart="<?= (int)$p['id'] ?>">
          + Add to Cart
        </button>
      <?php else: ?>
        <button class="btn btn-ghost btn-sm" disabled>Out of Stock</button>
      <?php endif; ?>
      <a href="/product.php?id=<?= (int)$p['id'] ?>"
         class="btn btn-outline btn-sm btn-pill">View</a>
    </div>
  </div>
</div>
