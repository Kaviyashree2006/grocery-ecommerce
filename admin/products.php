<?php
require_once __DIR__ . '/auth_guard.php';
$pageTitle  = 'Products';
$activePage = 'products';
$msg = ''; $error = '';

$categories = $pdo->query("SELECT id,name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action      = $_POST['action']      ?? '';
    $id          = (int)($_POST['id']    ?? 0);
    $name        = trim($_POST['name']        ?? '');
    $categoryId  = (int)($_POST['category_id']  ?? 0);
    $description = trim($_POST['description'] ?? '');
    $price       = (float)($_POST['price']    ?? 0);
    $stock       = (int)($_POST['stock']      ?? 0);
    $featured    = isset($_POST['featured']) ? 1 : 0;
    $image       = trim($_POST['image']       ?? '');

    if ($action === 'add' || $action === 'edit') {
        if (empty($name) || $categoryId <= 0 || $price <= 0) {
            $error = 'Name, category and price are required.';
        } else {
            try {
                if ($action === 'add') {
                    $stmt = $pdo->prepare("INSERT INTO products (category_id,name,description,price,image,stock,featured,created_at) VALUES (?,?,?,?,?,?,?,NOW())");
                    $stmt->execute([$categoryId,$name,$description,$price,$image,$stock,$featured]);
                    $msg = "Product '{$name}' added!";
                } else {
                    $stmt = $pdo->prepare("UPDATE products SET category_id=?,name=?,description=?,price=?,image=?,stock=?,featured=? WHERE id=?");
                    $stmt->execute([$categoryId,$name,$description,$price,$image,$stock,$featured,$id]);
                    $msg = "Product '{$name}' updated!";
                }
            } catch (PDOException $e) { $error = 'Save failed: '.$e->getMessage(); }
        }
    }

    if ($action === 'delete') {
        try {
            $pdo->prepare("DELETE FROM products WHERE id=?")->execute([$id]);
            $msg = 'Product deleted.';
        } catch (PDOException $e) { $error = 'Delete failed.'; }
    }

    if ($action === 'toggle_featured') {
        try {
            $pdo->prepare("UPDATE products SET featured = 1 - featured WHERE id=?")->execute([$id]);
        } catch (PDOException $e) {}
    }

    header('Location: /admin/products.php?msg='.urlencode($msg).'&err='.urlencode($error)); exit;
}

if (isset($_GET['msg'])) $msg   = htmlspecialchars($_GET['msg']);
if (isset($_GET['err'])) $error = htmlspecialchars($_GET['err']);

// ── Pagination ─────────────────────────────────────────────
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;
$search  = trim($_GET['search'] ?? '');
$where   = $search ? "WHERE p.name LIKE ?" : '';
$params  = $search ? ["%$search%"] : [];

try {
    $stmt = $pdo->prepare("SELECT p.*,c.name as cat_name FROM products p JOIN categories c ON c.id=p.category_id $where ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset");
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p $where");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    $totalPages = ceil($total / $perPage);
} catch (PDOException $e) { $products = []; $total = 0; $totalPages = 1; }

// Edit target
$editProduct = null;
if (isset($_GET['edit'])) {
    try { $s=$pdo->prepare("SELECT * FROM products WHERE id=? LIMIT 1"); $s->execute([(int)$_GET['edit']]); $editProduct=$s->fetch(PDO::FETCH_ASSOC); } catch(PDOException $e){}
}

require_once __DIR__ . '/header.php';
?>

<?php if ($msg):   ?><div class="alert alert-success" style="margin-bottom:16px">✓ <?= $msg ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"   style="margin-bottom:16px">✕ <?= $error ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start">

  <!-- Product list -->
  <div>
    <div class="admin-table-wrap">
      <div class="admin-table-header">
        <div class="admin-table-title">Products (<?= $total ?>)</div>
        <form method="GET" style="display:flex;gap:8px">
          <input type="text" name="search" class="form-input" style="height:32px;width:180px;font-size:.84rem"
                 placeholder="Search products..." value="<?= htmlspecialchars($search) ?>">
          <button type="submit" class="btn btn-primary btn-sm btn-pill">Search</button>
          <?php if($search): ?><a href="/admin/products.php" class="btn btn-ghost btn-sm btn-pill">Clear</a><?php endif; ?>
        </form>
      </div>
      <table class="admin-table">
        <thead><tr>
          <th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Featured</th><th>Actions</th>
        </tr></thead>
        <tbody>
          <?php foreach ($products as $p): ?>
          <tr>
            <td>
              <div class="admin-product-img">
                <?php if (!empty($p['image'])): ?>
                  <img src="/assets/images/products/<?= htmlspecialchars($p['image']) ?>"
                       alt="<?= htmlspecialchars($p['name']) ?>">
                <?php else: ?>
                  <span style="font-size:.6rem;color:var(--subtle);text-align:center;line-height:1.3">No<br>image</span>
                <?php endif; ?>
              </div>
            </td>
            <td style="font-weight:600;max-width:180px">
              <div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($p['name']) ?></div>
            </td>
            <td style="color:var(--muted);font-size:.82rem"><?= htmlspecialchars($p['cat_name']) ?></td>
            <td style="color:var(--green);font-weight:600">₹<?= number_format($p['price'],2) ?></td>
            <td>
              <?php if ($p['stock'] <= 0): ?>
                <span class="status-badge status-cancelled">Out</span>
              <?php elseif ($p['stock'] <= 5): ?>
                <span class="status-badge status-pending"><?= $p['stock'] ?></span>
              <?php else: ?>
                <?= $p['stock'] ?>
              <?php endif; ?>
            </td>
            <td>
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="toggle_featured">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button type="submit" class="status-badge <?= $p['featured']?'status-delivered':'status-cancelled' ?>"
                        style="border:none;cursor:pointer;padding:3px 10px">
                  <?= $p['featured'] ? 'Yes' : 'No' ?>
                </button>
              </form>
            </td>
            <td>
              <div class="action-group">
                <a href="/admin/products.php?edit=<?= $p['id'] ?>" class="action-btn action-edit">Edit</a>
                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this product?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $p['id'] ?>">
                  <button type="submit" class="action-btn action-delete">Delete</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"
           class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Add / Edit form -->
  <div style="background:var(--bg-card);border:1.5px solid var(--border);border-radius:var(--radius);padding:22px;position:sticky;top:80px">
    <h3 style="font-family:var(--font-head);font-weight:800;margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid var(--border)">
      <?= $editProduct ? '✏️ Edit Product' : '➕ Add Product' ?>
    </h3>
    <form method="POST">
      <input type="hidden" name="action" value="<?= $editProduct ? 'edit' : 'add' ?>">
      <?php if ($editProduct): ?>
        <input type="hidden" name="id" value="<?= $editProduct['id'] ?>">
      <?php endif; ?>

      <div class="form-group">
        <label class="form-label">Product Name <span>*</span></label>
        <input type="text" name="name" class="form-input" required
               value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Category <span>*</span></label>
        <select name="category_id" class="form-select" required>
          <option value="">— Select Category —</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= ($editProduct['category_id']??0)==$cat['id']?'selected':'' ?>>
              <?= htmlspecialchars($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-textarea" rows="3"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <div class="form-group">
          <label class="form-label">Price (₹) <span>*</span></label>
          <input type="number" name="price" class="form-input" step="0.01" min="0" required
                 value="<?= $editProduct['price'] ?? '' ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Stock Qty</label>
          <input type="number" name="stock" class="form-input" min="0"
                 value="<?= $editProduct['stock'] ?? 0 ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Image Filename</label>
        <input type="text" name="image" class="form-input" placeholder="tomato.jpg"
               value="<?= htmlspecialchars($editProduct['image'] ?? '') ?>">
        <div style="font-size:.72rem;color:var(--subtle);margin-top:3px">
          Place image in <code>assets/images/products/</code> then enter filename here.
        </div>
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:10px">
        <input type="checkbox" name="featured" id="featuredCheck" value="1"
               <?= ($editProduct['featured']??0)?'checked':'' ?> style="width:16px;height:16px">
        <label for="featuredCheck" class="form-label" style="margin-bottom:0;cursor:pointer">Mark as Featured</label>
      </div>
      <div style="display:flex;gap:8px;margin-top:4px">
        <button type="submit" class="btn btn-primary btn-md btn-pill">
          <?= $editProduct ? 'Update Product' : 'Add Product' ?>
        </button>
        <?php if ($editProduct): ?>
          <a href="/admin/products.php" class="btn btn-ghost btn-md btn-pill">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
