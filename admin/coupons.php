<?php
require_once __DIR__ . '/auth_guard.php';
$pageTitle  = 'Coupons';
$activePage = 'coupons';
$msg = ''; $error = '';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action==='add' || $action==='edit') {
        $code     = strtoupper(trim($_POST['code']         ?? ''));
        $type     = $_POST['discount_type']  ?? 'percent';
        $value    = (float)($_POST['discount_value']       ?? 0);
        $minOrder = (float)($_POST['min_order']            ?? 0);
        $maxUses  = (int)($_POST['max_uses']               ?? 0);
        $expires  = $_POST['expires_at'] !== '' ? $_POST['expires_at'] : null;
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (empty($code) || $value <= 0) { $error = 'Code and discount value are required.'; }
        else {
            try {
                if ($action==='add') {
                    $stmt=$pdo->prepare("INSERT INTO coupons (code,discount_type,discount_value,min_order,max_uses,used_count,expires_at,is_active) VALUES (?,?,?,?,?,0,?,?)");
                    $stmt->execute([$code,$type,$value,$minOrder,$maxUses,$expires,$isActive]);
                    $msg='Coupon created!';
                } else {
                    $stmt=$pdo->prepare("UPDATE coupons SET code=?,discount_type=?,discount_value=?,min_order=?,max_uses=?,expires_at=?,is_active=? WHERE id=?");
                    $stmt->execute([$code,$type,$value,$minOrder,$maxUses,$expires,$isActive,$id]);
                    $msg='Coupon updated!';
                }
            } catch(PDOException $e){ $error='Failed: code may already exist.'; }
        }
    }

    if ($action==='delete') {
        try { $pdo->prepare("DELETE FROM coupons WHERE id=?")->execute([$id]); $msg='Coupon deleted.'; } catch(PDOException $e){ $error='Delete failed.'; }
    }

    if ($action==='toggle') {
        try { $pdo->prepare("UPDATE coupons SET is_active=1-is_active WHERE id=?")->execute([$id]); } catch(PDOException $e){}
    }

    header('Location: /admin/coupons.php?msg='.urlencode($msg).'&err='.urlencode($error)); exit;
}

if (isset($_GET['msg'])) $msg   = htmlspecialchars($_GET['msg']);
if (isset($_GET['err'])) $error = htmlspecialchars($_GET['err']);

$coupons    = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$editCoupon = null;
if (isset($_GET['edit'])) { try { $s=$pdo->prepare("SELECT * FROM coupons WHERE id=? LIMIT 1"); $s->execute([(int)$_GET['edit']]); $editCoupon=$s->fetch(PDO::FETCH_ASSOC); } catch(PDOException $e){} }

require_once __DIR__ . '/header.php';
?>
<?php if($msg):  ?><div class="alert alert-success" style="margin-bottom:16px">✓ <?=$msg?></div><?php endif; ?>
<?php if($error):?><div class="alert alert-error"   style="margin-bottom:16px">✕ <?=$error?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start">
  <div class="admin-table-wrap">
    <div class="admin-table-header"><div class="admin-table-title">Coupon Codes (<?=count($coupons)?>)</div></div>
    <table class="admin-table">
      <thead><tr><th>Code</th><th>Type</th><th>Value</th><th>Min Order</th><th>Used/Max</th><th>Expires</th><th>Active</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($coupons as $c): ?>
        <tr>
          <td><code style="font-weight:700;background:var(--green-light);color:var(--green-dark);padding:2px 8px;border-radius:4px;font-size:.82rem"><?=htmlspecialchars($c['code'])?></code></td>
          <td style="font-size:.8rem"><?=$c['discount_type']==='percent'?'%':'₹ Fixed'?></td>
          <td style="font-weight:600;color:var(--green)"><?=$c['discount_type']==='percent'?$c['discount_value'].'%':'₹'.$c['discount_value']?></td>
          <td style="font-size:.82rem"><?=$c['min_order']>0?'₹'.$c['min_order']:'—'?></td>
          <td style="font-size:.82rem"><?=$c['used_count']?>/<?=$c['max_uses']>0?$c['max_uses']:'∞'?></td>
          <td style="font-size:.78rem;color:var(--subtle)"><?=$c['expires_at']?date('d M Y',strtotime($c['expires_at'])):'Never'?></td>
          <td>
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$c['id']?>">
              <button type="submit" class="status-badge <?=$c['is_active']?'status-delivered':'status-cancelled'?>" style="border:none;cursor:pointer"><?=$c['is_active']?'Active':'Off'?></button>
            </form>
          </td>
          <td>
            <div class="action-group">
              <a href="/admin/coupons.php?edit=<?=$c['id']?>" class="action-btn action-edit">Edit</a>
              <form method="POST" style="display:inline" onsubmit="return confirm('Delete coupon?')">
                <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$c['id']?>">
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
    <h3 style="font-family:var(--font-head);font-weight:800;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border)"><?=$editCoupon?'✏️ Edit Coupon':'➕ Create Coupon'?></h3>
    <form method="POST">
      <input type="hidden" name="action" value="<?=$editCoupon?'edit':'add'?>">
      <?php if($editCoupon): ?><input type="hidden" name="id" value="<?=$editCoupon['id']?>"><?php endif; ?>
      <div class="form-group"><label class="form-label">Code <span>*</span></label><input type="text" name="code" class="form-input" placeholder="FRESH10" style="text-transform:uppercase;letter-spacing:1px" required value="<?=htmlspecialchars($editCoupon['code']??'')?>"></div>
      <div class="form-group">
        <label class="form-label">Discount Type</label>
        <select name="discount_type" class="form-select">
          <option value="percent" <?=($editCoupon['discount_type']??'')==='percent'?'selected':''?>>Percentage (%)</option>
          <option value="fixed"   <?=($editCoupon['discount_type']??'')==='fixed'  ?'selected':''?>>Fixed Amount (₹)</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Discount Value <span>*</span></label><input type="number" name="discount_value" class="form-input" step="0.01" min="0" required value="<?=$editCoupon['discount_value']??''?>"></div>
      <div class="form-group"><label class="form-label">Minimum Order (₹)</label><input type="number" name="min_order" class="form-input" step="0.01" min="0" value="<?=$editCoupon['min_order']??0?>"></div>
      <div class="form-group"><label class="form-label">Max Uses (0 = unlimited)</label><input type="number" name="max_uses" class="form-input" min="0" value="<?=$editCoupon['max_uses']??0?>"></div>
      <div class="form-group"><label class="form-label">Expiry Date</label><input type="date" name="expires_at" class="form-input" value="<?=$editCoupon['expires_at']?date('Y-m-d',strtotime($editCoupon['expires_at'])):''; ?>"></div>
      <div class="form-group" style="display:flex;align-items:center;gap:10px">
        <input type="checkbox" name="is_active" id="couponActive" value="1" <?=($editCoupon['is_active']??1)?'checked':''?> style="width:16px;height:16px">
        <label for="couponActive" class="form-label" style="margin-bottom:0;cursor:pointer">Active</label>
      </div>
      <div style="display:flex;gap:8px">
        <button type="submit" class="btn btn-primary btn-md btn-pill"><?=$editCoupon?'Update':'Create Coupon'?></button>
        <?php if($editCoupon): ?><a href="/admin/coupons.php" class="btn btn-ghost btn-md btn-pill">Cancel</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
