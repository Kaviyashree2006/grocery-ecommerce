<?php
http_response_code(404);
$pageTitle = '404 — Page Not Found — FreshCart';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container page-enter">
  <div class="not-found-page">
    <div class="not-found-code">404</div>
    <div class="not-found-title">Oops! Page not found</div>
    <div class="not-found-sub">The page you're looking for doesn't exist or has been moved.</div>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
      <a href="/index.php"  class="btn btn-primary btn-lg btn-pill">🏠 Go Home</a>
      <a href="/search.php" class="btn btn-outline btn-lg btn-pill">🔍 Search Products</a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
