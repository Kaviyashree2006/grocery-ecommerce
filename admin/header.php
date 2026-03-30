<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= htmlspecialchars($pageTitle ?? 'Admin — FreshCart') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="/assets/css/style.css">
  <!-- Chart.js for dashboard -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
</head>
<body>
<div class="toast-container" id="toastContainer"></div>
<div class="spinner-overlay"  id="spinnerOverlay"><div class="spinner"></div></div>

<div class="admin-layout">

  <!-- Sidebar -->
  <aside class="admin-sidebar">
    <div class="admin-sidebar-logo">
      <div class="admin-logo-name">🌿 FreshCart</div>
      <div class="admin-logo-tag">Admin Panel</div>
    </div>
    <nav class="admin-nav">
      <div class="admin-nav-label">Main</div>
      <a href="/admin/index.php"      class="admin-nav-link <?= ($activePage??'')==='dashboard' ?'active':'' ?>">
        <span class="nav-icon">📊</span> Dashboard
      </a>
      <div class="admin-nav-label" style="margin-top:12px">Catalogue</div>
      <a href="/admin/categories.php" class="admin-nav-link <?= ($activePage??'')==='categories'?'active':'' ?>">
        <span class="nav-icon">🏷️</span> Categories
      </a>
      <a href="/admin/products.php"   class="admin-nav-link <?= ($activePage??'')==='products'  ?'active':'' ?>">
        <span class="nav-icon">🛍️</span> Products
      </a>
      <a href="/admin/banners.php"    class="admin-nav-link <?= ($activePage??'')==='banners'   ?'active':'' ?>">
        <span class="nav-icon">🖼️</span> Banners
      </a>
      <div class="admin-nav-label" style="margin-top:12px">Sales</div>
      <a href="/admin/orders.php"     class="admin-nav-link <?= ($activePage??'')==='orders'    ?'active':'' ?>">
        <span class="nav-icon">📦</span> Orders
      </a>
      <a href="/admin/users.php"      class="admin-nav-link <?= ($activePage??'')==='users'     ?'active':'' ?>">
        <span class="nav-icon">👥</span> Users
      </a>
      <div class="admin-nav-label" style="margin-top:12px">Offers</div>
      <a href="/admin/coupons.php"    class="admin-nav-link <?= ($activePage??'')==='coupons'   ?'active':'' ?>">
        <span class="nav-icon">🎟️</span> Coupons
      </a>
      <div class="admin-nav-label" style="margin-top:12px">Store</div>
      <a href="/index.php" target="_blank" class="admin-nav-link">
        <span class="nav-icon">🌐</span> View Store
      </a>
    </nav>
    <div class="admin-sidebar-footer">
      <button class="admin-logout-btn" onclick="window.location='/admin/logout.php'">
        🚪 Logout
      </button>
    </div>
  </aside>

  <!-- Main -->
  <div class="admin-main">
    <div class="admin-topbar">
      <div class="admin-page-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></div>
      <div style="display:flex;align-items:center;gap:12px">
        <span style="font-size:.82rem;color:var(--muted)">Welcome, Admin</span>
        <a href="/index.php" target="_blank" class="btn btn-ghost btn-sm btn-pill">View Store ↗</a>
      </div>
    </div>
    <div class="admin-content">
