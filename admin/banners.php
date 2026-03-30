<?php
require_once __DIR__ . '/auth_guard.php';
$pageTitle  = 'Banners';
$activePage = 'banners';
$msg = ''; $error = '';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action==='add' || $action==='edit') {
        $title       = trim($_POST['title']         ?? '');
        $subtitle    = trim($_POST['subtitle']      ?? '');
        $eyebrow     = trim($_POST['eyebrow']       ?? '');
        $sub         = trim($_POST['sub']           ?? '');
        $ctaText     = trim($_POST['cta_text']      ?? 'Shop Now');
        $catSlug     = trim($_POST['category_slug'] ?? '');
        $bgColor     = trim($_POST['bg_color']      ?? 'linear-gradient(135deg,#1a7a3c,#1DB954)');
        $image       = trim($_POST['image']         ?? '');
        $sortOrder   = (int)($_POST['sort_order']   ?? 0);
        $isActive    = isset($_POST['is_active']) ? 1 : 0;

        try {
            if ($action==='add') {
                $stmt=$pdo->prepare("INSERT INTO banners (title,subtitle,eyebrow,sub,cta_text,category_slug,bg_color,image,sort_order,is_active) VALUES (?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$title,$subtitle,$eyebrow,$sub,$ctaText,$catSlug,$bgColor,$image,$sortOrder,$isActive]);
                $msg = 'Banner added!';
            } else {
                $stmt=$pdo->prepare("UPDATE banners SET title=?,subtitle=?,eyebrow=?,sub=?,cta_text=?,category_slug=?,bg_color=?,image=?,sort_order=?,is_active=? WHERE id=?");
                $stmt->execute([$title,$subtitle,$eyebrow,$sub,$ctaText,$catSlug,$bgColor,$image,$sortOrder,$isActive,$id]);
                $msg = 'Banner updated!';
            }
        } catch(PDOException $e){ $error='Save failed.'; }
    }

    if ($action==='delete') {
        try { $pdo->prepare("DELETE FROM banners WHERE id=?")->execute([$id]); $msg='Banner deleted.'; } catch(PDOException $e){ $error='Delete failed.'; }
    }

    if ($action==='toggle') {
        try { $pdo->prepare("UPDATE banners SET is_active=1-is_active WHERE id=?")->execute([$id]); } catch(PDOException $e){}
    }

    header('Location: /admin/banners.php?msg='.urlencode($msg).'&err='.urlencode($error)); exit;
}

if (isset($_GET['msg'])) $msg   = htmlspecialchars($_GET['msg']);
if (isset($_GET['err'])) $error = htmlspecialchars($_GET['err']);

$banners    = $pdo->query("SELECT * FROM banners ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
$categories = $pdo->query("SELECT slug,name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$editBanner = null;
if (isset($_GET['edit'])) { try { $s=$pdo->prepare("SELECT * FROM banners WHERE id=? LIMIT 1"); $s->execute([(int)$_GET['edit']]); $editBanner=$s->fetch(PDO::FETCH_ASSOC); } catch(PDOException $e){} }

require_once __DIR__ . '/header.php';
?>
<?php if($msg):  ?><div class="alert alert-success" style="margin-bottom:16px">✓ <?=$msg?></div><?php endif; ?>
<?php if($error):?><div class="alert alert-error"   style="margin-bottom:16px">✕ <?=$error?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start">
  <!-- Banner list -->
  <div class="admin-table-wrap">
    <div class="admin-table-header">
      <div class="admin-table-title">Hero Banners (<?=count($banners)?>)</div>
      <div style="font-size:.76rem;color:var(--muted)">These control the home page slider</div>
    </div>
    <table class="admin-table">
      <thead><tr><th>Order</th><th>Title</th><th>Subtitle</th><th>Category</th><th>Active</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($banners as $b): ?>
        <tr>
          <td style="text-align:center;font-weight:600"><?=$b['sort_order']?></td>
          <td style="font-weight:600"><?=htmlspecialchars($b['title'])?></td>
          <td><?=htmlspecialchars($b['subtitle'])?></td>
          <td style="font-size:.8rem;color:var(--muted)"><?=htmlspecialchars($b['category_slug'])?></td>
          <td>
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?=$b['id']?>">
              <button type="submit" class="status-badge <?=$b['is_active']?'status-delivered':'status-cancelled'?>" style="border:none;cursor:pointer">
                <?=$b['is_active']?'Active':'Hidden'?>
              </button>
            </form>
          </td>
          <td>
            <div class="action-group">
              <a href="/admin/banners.php?edit=<?=$b['id']?>" class="action-btn action-edit">Edit</a>
              <form method="POST" style="display:inline" onsubmit="return confirm('Delete banner?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?=$b['id']?>">
                <button type="submit" class="action-btn action-delete">Delete</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Form -->
  <div style="background:var(--bg-card);border:1.5px solid var(--border);border-radius:var(--radius);padding:22px;position:sticky;top:80px">
    <h3 style="font-family:var(--font-head);font-weight:800;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border)">
      <?=$editBanner?'✏️ Edit Banner':'➕ Add Banner'?>
    </h3>
    <form method="POST">
      <input type="hidden" name="action" value="<?=$editBanner?'edit':'add'?>">
      <?php if($editBanner): ?><input type="hidden" name="id" value="<?=$editBanner['id']?>"><?php endif; ?>
      <div class="form-group"><label class="form-label">Title (e.g. "Fresh")</label><input type="text" name="title" class="form-input" required value="<?=htmlspecialchars($editBanner['title']??'')?>"></div>
      <div class="form-group"><label class="form-label">Subtitle (bold, e.g. "Vegetables")</label><input type="text" name="subtitle" class="form-input" value="<?=htmlspecialchars($editBanner['subtitle']??'')?>"></div>
      <div class="form-group"><label class="form-label">Eyebrow text</label><input type="text" name="eyebrow" class="form-input" placeholder="Farm Fresh Daily" value="<?=htmlspecialchars($editBanner['eyebrow']??'')?>"></div>
      <div class="form-group"><label class="form-label">Subline text</label><input type="text" name="sub" class="form-input" placeholder="Delivered by 8am" value="<?=htmlspecialchars($editBanner['sub']??'')?>"></div>
      <div class="form-group"><label class="form-label">CTA Button Text</label><input type="text" name="cta_text" class="form-input" placeholder="Shop Now" value="<?=htmlspecialchars($editBanner['cta_text']??'Shop Now')?>"></div>
      <div class="form-group">
        <label class="form-label">Link to Category</label>
        <select name="category_slug" class="form-select">
          <option value="">— None —</option>
          <?php foreach($categories as $c): ?><option value="<?=$c['slug']?>" <?=($editBanner['category_slug']??'')===$c['slug']?'selected':''?>><?=htmlspecialchars($c['name'])?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Background Gradient</label><input type="text" name="bg_color" class="form-input" placeholder="linear-gradient(135deg,#1a7a3c,#1DB954)" value="<?=htmlspecialchars($editBanner['bg_color']??'linear-gradient(135deg,#1a7a3c,#1DB954)')?>"></div>
      <div class="form-group"><label class="form-label">Image Filename</label><input type="text" name="image" class="form-input" placeholder="banner-veg.png" value="<?=htmlspecialchars($editBanner['image']??'')?>"><div style="font-size:.72rem;color:var(--subtle);margin-top:3px">Place in <code>assets/images/banners/</code></div></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <div class="form-group"><label class="form-label">Sort Order</label><input type="number" name="sort_order" class="form-input" min="0" value="<?=$editBanner['sort_order']??0?>"></div>
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:10px">
        <input type="checkbox" name="is_active" id="bannerActive" value="1" <?=($editBanner['is_active']??1)?'checked':''?> style="width:16px;height:16px">
        <label for="bannerActive" class="form-label" style="margin-bottom:0;cursor:pointer">Active (show on site)</label>
      </div>
      <div style="display:flex;gap:8px">
        <button type="submit" class="btn btn-primary btn-md btn-pill"><?=$editBanner?'Update':'Add Banner'?></button>
        <?php if($editBanner): ?><a href="/admin/banners.php" class="btn btn-ghost btn-md btn-pill">Cancel</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
