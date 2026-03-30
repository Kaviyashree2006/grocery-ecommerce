<?php
require_once __DIR__ . '/auth_guard.php';
$pageTitle  = 'Orders';
$activePage = 'orders';
$msg = '';

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $oid    = (int)$_POST['order_id'];
    $status = $_POST['status'] ?? '';
    $allowed = ['pending','confirmed','processing','shipped','delivered','cancelled'];
    if (in_array($status, $allowed)) {
        try { $pdo->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$status,$oid]); $msg='Status updated!'; } catch(PDOException $e){ $msg='Update failed.'; }
    }
}

$search  = trim($_GET['search'] ?? '');
$filter  = $_GET['status'] ?? '';
$page    = max(1,(int)($_GET['page'] ?? 1));
$perPage = 15; $offset = ($page-1)*$perPage;

$where  = []; $params = [];
if ($search) { $where[] = "(o.customer_name LIKE ? OR o.id LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($filter) { $where[] = "o.status=?"; $params[] = $filter; }
$whereStr = $where ? 'WHERE '.implode(' AND ',$where) : '';

try {
    $stmt = $pdo->prepare("SELECT o.* FROM orders o $whereStr ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset");
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM orders o $whereStr");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    $totalPages = ceil($total/$perPage);
} catch(PDOException $e){ $orders=[]; $total=0; $totalPages=1; }

require_once __DIR__ . '/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success" style="margin-bottom:16px">✓ <?= $msg ?></div><?php endif; ?>

<div class="admin-table-wrap">
  <div class="admin-table-header" style="flex-wrap:wrap;gap:10px">
    <div class="admin-table-title">All Orders (<?= $total ?>)</div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <!-- Status filter -->
      <select class="sort-select" onchange="const u=new URL(window.location);u.searchParams.set('status',this.value);u.searchParams.delete('page');window.location=u;">
        <option value="">All Statuses</option>
        <?php foreach(['pending','confirmed','processing','shipped','delivered','cancelled'] as $s): ?>
          <option value="<?=$s?>" <?=$filter===$s?'selected':''?>><?=ucfirst($s)?></option>
        <?php endforeach; ?>
      </select>
      <!-- Search -->
      <form method="GET" style="display:flex;gap:6px">
        <?php if($filter): ?><input type="hidden" name="status" value="<?=htmlspecialchars($filter)?>"> <?php endif; ?>
        <input type="text" name="search" class="form-input" style="height:32px;width:180px;font-size:.84rem" placeholder="Search name / ID..." value="<?=htmlspecialchars($search)?>">
        <button type="submit" class="btn btn-primary btn-sm btn-pill">Go</button>
        <?php if($search): ?><a href="/admin/orders.php" class="btn btn-ghost btn-sm btn-pill">✕</a><?php endif; ?>
      </form>
    </div>
  </div>

  <table class="admin-table">
    <thead><tr>
      <th>#ID</th><th>Customer</th><th>Phone</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th>Actions</th>
    </tr></thead>
    <tbody>
      <?php foreach ($orders as $o): ?>
      <tr>
        <td style="font-weight:700;font-size:.82rem">#FC-<?=str_pad($o['id'],5,'0',STR_PAD_LEFT)?></td>
        <td>
          <div style="font-weight:600;font-size:.88rem"><?=htmlspecialchars($o['customer_name'])?></div>
          <div style="font-size:.74rem;color:var(--subtle)"><?=htmlspecialchars($o['city'])?></div>
        </td>
        <td style="font-size:.82rem;color:var(--muted)"><?=htmlspecialchars($o['phone'])?></td>
        <td style="color:var(--green);font-weight:700">₹<?=number_format($o['total'],2)?></td>
        <td style="text-transform:uppercase;font-size:.78rem;font-weight:600"><?=htmlspecialchars($o['payment_method'])?></td>
        <td>
          <form method="POST" style="display:inline">
            <input type="hidden" name="update_status" value="1">
            <input type="hidden" name="order_id" value="<?=$o['id']?>">
            <select name="status" class="status-select" data-order-id="<?=$o['id']?>" onchange="this.form.submit()">
              <?php foreach(['pending','confirmed','processing','shipped','delivered','cancelled'] as $s): ?>
                <option value="<?=$s?>" <?=$o['status']===$s?'selected':''?>><?=ucfirst($s)?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </td>
        <td style="font-size:.78rem;color:var(--subtle)"><?=date('d M Y',strtotime($o['created_at']))?></td>
        <td>
          <a href="/admin/orders.php?view=<?=$o['id']?>" class="action-btn action-view">View</a>
        </td>
      </tr>
      <!-- Expandable items row -->
      <?php if (isset($_GET['view']) && (int)$_GET['view'] === (int)$o['id']): ?>
      <?php
        try {
            $is = $pdo->prepare("SELECT oi.*,p.name FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?");
            $is->execute([$o['id']]); $orderItems = $is->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e){ $orderItems=[]; }
      ?>
      <tr><td colspan="8" style="background:var(--bg);padding:14px 18px">
        <div style="font-weight:600;margin-bottom:8px;font-size:.84rem">Order Items:</div>
        <?php foreach($orderItems as $oi): ?>
          <div style="font-size:.82rem;color:var(--text-mid);margin-bottom:3px">
            • <?=htmlspecialchars($oi['name'])?> × <?=$oi['quantity']?> = ₹<?=number_format($oi['price']*$oi['quantity'],2)?>
          </div>
        <?php endforeach; ?>
        <div style="margin-top:8px;font-size:.82rem;color:var(--muted)">
          📍 <?=htmlspecialchars($o['address'])?>, <?=htmlspecialchars($o['city'])?> — <?=htmlspecialchars($o['pincode'])?>
        </div>
      </td></tr>
      <?php endif; ?>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="pagination">
  <?php for($i=1;$i<=$totalPages;$i++): ?>
    <a href="?page=<?=$i?>&search=<?=urlencode($search)?>&status=<?=urlencode($filter)?>"
       class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
