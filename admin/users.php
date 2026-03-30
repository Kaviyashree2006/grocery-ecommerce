<?php
// admin/users.php
require_once __DIR__ . '/auth_guard.php';
$pageTitle  = 'Users';
$activePage = 'users';

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['toggle_user'])) {
    $uid=(int)$_POST['user_id'];
    try { $pdo->prepare("UPDATE users SET is_active=1-is_active WHERE id=?")->execute([$uid]); } catch(PDOException $e){}
    header('Location: /admin/users.php'); exit;
}

$search = trim($_GET['search']??'');
$where  = $search ? "WHERE name LIKE ? OR email LIKE ?" : '';
$params = $search ? ["%$search%","%$search%"] : [];

try {
    $stmt=$pdo->prepare("SELECT u.*,(SELECT COUNT(*) FROM orders WHERE user_id=u.id) as order_count FROM users u $where ORDER BY u.created_at DESC");
    $stmt->execute($params);
    $users=$stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e){ $users=[]; }

require_once __DIR__ . '/header.php';
?>
<div class="admin-table-wrap">
  <div class="admin-table-header">
    <div class="admin-table-title">All Users (<?=count($users)?>)</div>
    <form method="GET" style="display:flex;gap:8px">
      <input type="text" name="search" class="form-input" style="height:32px;width:200px;font-size:.84rem" placeholder="Search name or email..." value="<?=htmlspecialchars($search)?>">
      <button type="submit" class="btn btn-primary btn-sm btn-pill">Search</button>
      <?php if($search): ?><a href="/admin/users.php" class="btn btn-ghost btn-sm btn-pill">Clear</a><?php endif; ?>
    </form>
  </div>
  <table class="admin-table">
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Joined</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach($users as $u): ?>
      <tr>
        <td style="font-weight:600"><?=htmlspecialchars($u['name'])?></td>
        <td style="color:var(--muted);font-size:.84rem"><?=htmlspecialchars($u['email'])?></td>
        <td style="font-size:.84rem"><?=htmlspecialchars($u['phone']??'—')?></td>
        <td style="text-align:center"><?=$u['order_count']?></td>
        <td style="font-size:.78rem;color:var(--subtle)"><?=date('d M Y',strtotime($u['created_at']))?></td>
        <td><span class="status-badge <?=$u['is_active']?'status-delivered':'status-cancelled'?>"><?=$u['is_active']?'Active':'Inactive'?></span></td>
        <td>
          <form method="POST" style="display:inline">
            <input type="hidden" name="toggle_user" value="1">
            <input type="hidden" name="user_id" value="<?=$u['id']?>">
            <button type="submit" class="action-btn <?=$u['is_active']?'action-delete':'action-edit'?>">
              <?=$u['is_active']?'Deactivate':'Activate'?>
            </button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
