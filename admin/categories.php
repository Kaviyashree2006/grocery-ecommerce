<?php
require_once __DIR__ . '/auth_guard.php';
$pageTitle  = 'Categories';
$activePage = 'categories';
$msg = ''; $error = '';

// ── Handle POST actions ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $name     = trim($_POST['name']     ?? '');
        $slug     = trim($_POST['slug']     ?? '');
        $icon     = trim($_POST['icon']     ?? '🛒');
        $bgColor  = trim($_POST['bg_color'] ?? 'linear-gradient(135deg,#1a7a3c,#1DB954)');
        $id       = (int)($_POST['id']      ?? 0);

        if (empty($name) || empty($slug)) { $error = 'Name and slug are required.'; }
        else {
            try {
                if ($action === 'add') {
                    $stmt = $pdo->prepare("INSERT INTO categories (name,slug,icon,bg_color,created_at) VALUES (?,?,?,?,NOW())");
                    $stmt->execute([$name, $slug, $icon, $bgColor]);
                    $msg = 'Category added!';
                } else {
                    $stmt = $pdo->prepare("UPDATE categories SET name=?,slug=?,icon=?,bg_color=? WHERE id=?");
                    $stmt->execute([$name, $slug, $icon, $bgColor, $id]);
                    $msg = 'Category updated!';
                }
            } catch (PDOException $e) { $error = 'Failed: slug may already exist.'; }
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $count = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id=?");
            $count->execute([$id]);
            if ($count->fetchColumn() > 0) {
                $error = 'Cannot delete: this category has products. Remove products first.';
            } else {
                $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
                $msg = 'Category deleted.';
            }
        } catch (PDOException $e) { $error = 'Delete failed.'; }
    }
    header('Location: /admin/categories.php?msg='.urlencode($msg).'&err='.urlencode($error)); exit;
}

if (isset($_GET['msg'])) $msg   = htmlspecialchars($_GET['msg']);
if (isset($_GET['err'])) $error = htmlspecialchars($_GET['err']);

$categories = $pdo->query("SELECT c.*,COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id GROUP BY c.id ORDER BY c.name ASC")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/header.php';
?>

<?php if ($msg):   ?><div class="alert alert-success" style="margin-bottom:16px">✓ <?= $msg ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"   style="margin-bottom:16px">✕ <?= $error ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start">

  <!-- Category list -->
  <div class="admin-table-wrap">
    <div class="admin-table-header">
      <div class="admin-table-title">All Categories (<?= count($categories) ?>)</div>
    </div>
    <table class="admin-table">
      <thead><tr><th>Icon</th><th>Name</th><th>Slug</th><th>Products</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($categories as $cat): ?>
        <tr>
          <td style="font-size:1.4rem"><?= htmlspecialchars($cat['icon']) ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($cat['name']) ?></td>
          <td><code style="font-size:.76rem;background:var(--bg);padding:2px 7px;border-radius:4px"><?= htmlspecialchars($cat['slug']) ?></code></td>
          <td><?= $cat['product_count'] ?></td>
          <td>
            <div class="action-group">
              <button class="action-btn action-edit"
                onclick="fillEditForm(<?= $cat['id'] ?>,'<?= addslashes($cat['name']) ?>','<?= addslashes($cat['slug']) ?>','<?= addslashes($cat['icon']) ?>','<?= addslashes($cat['bg_color']??'') ?>')">
                Edit
              </button>
              <form method="POST" style="display:inline" onsubmit="return confirm('Delete <?= htmlspecialchars($cat['name']) ?>?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                <button type="submit" class="action-btn action-delete">Delete</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Add / Edit form -->
  <div style="background:var(--bg-card);border:1.5px solid var(--border);border-radius:var(--radius);padding:22px;position:sticky;top:80px">
    <h3 id="formTitle" style="font-family:var(--font-head);font-weight:800;margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid var(--border)">
      ➕ Add Category
    </h3>
    <form method="POST" id="catForm">
      <input type="hidden" name="action" id="formAction" value="add">
      <input type="hidden" name="id"     id="formId"     value="0">
      <div class="form-group">
        <label class="form-label">Name <span>*</span></label>
        <input type="text" name="name" id="fName" class="form-input" placeholder="e.g. Vegetables" required>
      </div>
      <div class="form-group">
        <label class="form-label">Slug <span>*</span></label>
        <input type="text" name="slug" id="fSlug" class="form-input" placeholder="e.g. vegetables" required>
        <div style="font-size:.74rem;color:var(--subtle);margin-top:3px">Lowercase, hyphens only. Auto-fills from name.</div>
      </div>
      <div class="form-group">
        <label class="form-label">Emoji Icon</label>
        <input type="text" name="icon" id="fIcon" class="form-input" placeholder="🥦" maxlength="4">
      </div>
      <div class="form-group">
        <label class="form-label">Banner Gradient</label>
        <input type="text" name="bg_color" id="fBg" class="form-input"
               placeholder="linear-gradient(135deg,#1a7a3c,#1DB954)"
               value="linear-gradient(135deg,#1a7a3c,#1DB954)">
        <div style="font-size:.74rem;color:var(--subtle);margin-top:3px">CSS gradient for category banner.</div>
      </div>
      <div style="display:flex;gap:8px">
        <button type="submit" class="btn btn-primary btn-md btn-pill" id="submitBtn">Add Category</button>
        <button type="button" class="btn btn-ghost btn-md btn-pill" onclick="resetForm()">Reset</button>
      </div>
    </form>
  </div>
</div>

<script>
// Auto-slug from name
document.getElementById('fName').addEventListener('input', function(){
  const slug = document.getElementById('fSlug');
  if (!slug.dataset.manual) {
    slug.value = this.value.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
  }
});
document.getElementById('fSlug').addEventListener('input', function(){ this.dataset.manual = '1'; });

function fillEditForm(id, name, slug, icon, bg) {
  document.getElementById('formTitle').textContent = '✏️ Edit Category';
  document.getElementById('formAction').value = 'edit';
  document.getElementById('formId').value = id;
  document.getElementById('fName').value  = name;
  document.getElementById('fSlug').value  = slug; document.getElementById('fSlug').dataset.manual = '1';
  document.getElementById('fIcon').value  = icon;
  document.getElementById('fBg').value    = bg;
  document.getElementById('submitBtn').textContent = 'Update Category';
  document.getElementById('catForm').scrollIntoView({behavior:'smooth',block:'start'});
}
function resetForm() {
  document.getElementById('formTitle').textContent = '➕ Add Category';
  document.getElementById('formAction').value = 'add';
  document.getElementById('formId').value = '0';
  document.getElementById('catForm').reset();
  delete document.getElementById('fSlug').dataset.manual;
  document.getElementById('submitBtn').textContent = 'Add Category';
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
