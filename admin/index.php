<?php
require_once __DIR__ . '/auth_guard.php';
$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

// Stats
try {
    $totalOrders   = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $totalRevenue  = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
    $totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $totalUsers    = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $lowStock      = $pdo->query("SELECT * FROM products WHERE stock > 0 AND stock <= 5 ORDER BY stock ASC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    $recentOrders  = $pdo->query("SELECT o.*,u.name as user_name FROM orders o LEFT JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);

    // Revenue last 7 days for chart
    $chartData = [];
    for ($i = 6; $i >= 0; $i--) {
        $date  = date('Y-m-d', strtotime("-$i days"));
        $label = date('D', strtotime("-$i days"));
        $stmt  = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE DATE(created_at)=? AND status!='cancelled'");
        $stmt->execute([$date]);
        $chartData[] = ['label' => $label, 'value' => (float)$stmt->fetchColumn()];
    }
} catch (PDOException $e) {
    $totalOrders=$totalRevenue=$totalProducts=$totalUsers=0;
    $lowStock=$recentOrders=$chartData=[];
}

require_once __DIR__ . '/header.php';
?>

<!-- Stats -->
<div class="stats-grid">
  <div class="stat-card green">
    <div class="stat-label">Total Orders</div>
    <div class="stat-value"><?= number_format($totalOrders) ?></div>
    <div class="stat-delta">↑ All time</div>
  </div>
  <div class="stat-card orange">
    <div class="stat-label">Total Revenue</div>
    <div class="stat-value">₹<?= number_format($totalRevenue, 0) ?></div>
    <div class="stat-delta">↑ Excl. cancelled</div>
  </div>
  <div class="stat-card purple">
    <div class="stat-label">Products</div>
    <div class="stat-value"><?= $totalProducts ?></div>
    <div class="stat-delta">In catalogue</div>
  </div>
  <div class="stat-card teal">
    <div class="stat-label">Registered Users</div>
    <div class="stat-value"><?= $totalUsers ?></div>
    <div class="stat-delta">Total accounts</div>
  </div>
</div>

<!-- Revenue Chart + Low Stock -->
<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;margin-bottom:24px">

  <!-- Chart -->
  <div class="admin-table-wrap">
    <div class="admin-table-header">
      <div class="admin-table-title">Revenue — Last 7 Days</div>
    </div>
    <div style="padding:20px">
      <canvas id="revenueChart" height="120"></canvas>
    </div>
  </div>

  <!-- Low stock -->
  <div class="admin-table-wrap">
    <div class="admin-table-header">
      <div class="admin-table-title">⚠️ Low Stock Alert</div>
    </div>
    <?php if (empty($lowStock)): ?>
      <div style="padding:20px;font-size:.84rem;color:var(--muted)">All products are well stocked!</div>
    <?php else: ?>
      <table class="admin-table">
        <thead><tr><th>Product</th><th>Stock</th></tr></thead>
        <tbody>
          <?php foreach ($lowStock as $p): ?>
          <tr>
            <td style="font-size:.84rem"><?= htmlspecialchars($p['name']) ?></td>
            <td><span class="status-badge status-pending"><?= $p['stock'] ?> left</span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<!-- Recent Orders -->
<div class="admin-table-wrap">
  <div class="admin-table-header">
    <div class="admin-table-title">Recent Orders</div>
    <a href="/admin/orders.php" class="btn btn-ghost btn-sm btn-pill">View All →</a>
  </div>
  <table class="admin-table">
    <thead><tr>
      <th>#ID</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th>Action</th>
    </tr></thead>
    <tbody>
      <?php foreach ($recentOrders as $o): ?>
      <tr>
        <td style="font-weight:600;font-size:.82rem">#FC-<?= str_pad($o['id'],5,'0',STR_PAD_LEFT) ?></td>
        <td><?= htmlspecialchars($o['customer_name']) ?></td>
        <td style="color:var(--green);font-weight:600">₹<?= number_format($o['total'],2) ?></td>
        <td style="text-transform:uppercase;font-size:.8rem"><?= htmlspecialchars($o['payment_method']) ?></td>
        <td><span class="status-badge status-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
        <td style="color:var(--subtle);font-size:.8rem"><?= date('d M', strtotime($o['created_at'])) ?></td>
        <td><a href="/admin/orders.php?id=<?= $o['id'] ?>" class="action-btn action-view">View</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
const ctx = document.getElementById('revenueChart');
if (ctx) {
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: [<?= implode(',', array_map(fn($d) => '"'.$d['label'].'"', $chartData)) ?>],
      datasets: [{
        label: 'Revenue (₹)',
        data:  [<?= implode(',', array_column($chartData,'value')) ?>],
        backgroundColor: 'rgba(29,185,84,0.2)',
        borderColor:     '#1DB954',
        borderWidth: 2,
        borderRadius: 6,
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' }, ticks: { callback: v => '₹'+v } },
        x: { grid: { display: false } }
      }
    }
  });
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
