<?php
// ── Start session ──────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Database connection ────────────────────────────────────
require_once __DIR__ . '/../config/database.php';

// ── Cart count from session ────────────────────────────────
$cartCount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += (int)$qty;
    }
}

// ── Logged-in user info ────────────────────────────────────
$loggedIn     = isset($_SESSION['user']);
$userName     = $loggedIn ? htmlspecialchars($_SESSION['user']['name']) : '';
$userInitials = '';
if ($loggedIn) {
    $parts = explode(' ', $userName);
    $userInitials = strtoupper(substr($parts[0], 0, 1));
    if (isset($parts[1])) $userInitials .= strtoupper(substr($parts[1], 0, 1));
}

// ── Current page for active nav highlighting ───────────────
$currentPage = basename($_SERVER['PHP_SELF']);

// ── Search query ───────────────────────────────────────────
$searchQuery = isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '';

// ── Page title & meta ──────────────────────────────────────
$pageTitle       = isset($pageTitle)       ? $pageTitle       : 'FreshCart — Fresh Groceries Delivered';
$pageDescription = isset($pageDescription) ? $pageDescription : 'Order fresh vegetables, fruits, beverages, snacks and more. Same-day delivery available.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= $pageDescription ?>">
    <meta property="og:title"       content="<?= htmlspecialchars($pageTitle) ?>">
    <meta property="og:description" content="<?= $pageDescription ?>">
    <meta property="og:type"        content="website">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌿</text></svg>">
</head>
<body class="page-enter">

<!-- ── Toast container ───────────────────────────────────── -->
<div class="toast-container" id="toastContainer"></div>

<!-- ── Spinner overlay ───────────────────────────────────── -->
<div class="spinner-overlay" id="spinnerOverlay">
    <div class="spinner"></div>
</div>

<!-- ── Mobile nav overlay ────────────────────────────────── -->
<div class="mobile-nav" id="mobileNav">
    <button class="mobile-nav-close" id="mobileNavClose" aria-label="Close menu">✕</button>
    <a href="/index.php"    class="<?= $currentPage==='index.php'   ?'nav-active':'' ?>">🏠 Home</a>
    <a href="/search.php"   class="<?= $currentPage==='search.php'  ?'nav-active':'' ?>">🔍 Search</a>
    <a href="/deals.php"    class="<?= $currentPage==='deals.php'   ?'nav-active':'' ?>">🔥 Deals</a>
    <a href="/wishlist.php" class="<?= $currentPage==='wishlist.php'?'nav-active':'' ?>">♡ Wishlist</a>
    <a href="/cart.php"     class="<?= $currentPage==='cart.php'    ?'nav-active':'' ?>">🛒 Cart (<?= $cartCount ?>)</a>
    <?php if ($loggedIn): ?>
        <a href="/orders.php">📦 My Orders</a>
        <a href="/profile.php">👤 Profile</a>
        <a href="/logout.php">🚪 Logout</a>
    <?php else: ?>
        <a href="/login.php">🔑 Login</a>
        <a href="/register.php">✨ Register</a>
    <?php endif; ?>
</div>

<!-- ════════════════════════════════════════════════════════
     SITE HEADER
     ════════════════════════════════════════════════════════ -->
<header class="site-header" id="siteHeader">
    <div class="header-inner">

        <!-- Logo -->
        <a href="/index.php" class="logo" aria-label="FreshCart Home">
            <span class="logo-name">🌿 FreshCart</span>
            <span class="logo-tag">Fresh at your door</span>
        </a>

        <!-- Search bar -->
        <form class="header-search" action="/search.php" method="GET" role="search">
            <input
                type="text"
                name="q"
                value="<?= $searchQuery ?>"
                placeholder="Search vegetables, fruits, snacks..."
                aria-label="Search products"
                autocomplete="off"
                id="headerSearchInput"
            >
            <button type="submit" aria-label="Search">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                </svg>
            </button>
        </form>

        <!-- Desktop nav -->
        <nav class="header-nav" aria-label="Main navigation">
            <a href="/index.php"  class="<?= $currentPage==='index.php' ?'nav-active':'' ?>">Home</a>
            <a href="/deals.php"  class="<?= $currentPage==='deals.php' ?'nav-active':'' ?>">🔥 Deals</a>

            <?php if ($loggedIn): ?>
                <div class="user-menu">
                    <button class="user-btn" aria-label="User menu">
                        <div class="user-avatar"><?= $userInitials ?></div>
                        Hi, <?= strtok($userName, ' ') ?>
                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="user-dropdown">
                        <a href="/orders.php">📦 My Orders</a>
                        <a href="/profile.php">👤 Profile</a>
                        <a href="/wishlist.php">♡ Wishlist</a>
                        <div class="dropdown-divider"></div>
                        <a href="/logout.php" style="color:var(--red)">🚪 Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="/login.php"    class="<?= $currentPage==='login.php'   ?'nav-active':'' ?>">Login</a>
                <a href="/register.php" class="<?= $currentPage==='register.php'?'nav-active':'' ?>">Register</a>
            <?php endif; ?>

            <!-- Cart button -->
            <a href="/cart.php" class="cart-btn" aria-label="Cart (<?= $cartCount ?> items)">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <path d="M16 10a4 4 0 0 1-8 0"/>
                </svg>
                Cart
                <span class="cart-count" id="cartCount"><?= $cartCount ?></span>
            </a>
        </nav>

        <!-- Hamburger (mobile) -->
        <button class="hamburger" id="hamburgerBtn" aria-label="Open menu">
            <span></span><span></span><span></span>
        </button>

    </div>
</header>

<!-- ════════════════════════════════════════════════════════
     OFFERS STRIP
     ════════════════════════════════════════════════════════ -->
<div class="offers-strip" aria-label="Current offers">
    <div class="marquee-track">
        <span>FREE delivery on orders above ₹499</span>
        <span>Fresh produce sourced daily from farms</span>
        <span>10% off on your first order — use FRESH10</span>
        <span>Same-day delivery before 10am orders</span>
        <span>100% fresh guarantee or full refund</span>
        <span>New arrivals every Monday &amp; Thursday</span>
        <span>FREE delivery on orders above ₹499</span>
        <span>Fresh produce sourced daily from farms</span>
        <span>10% off on your first order — use FRESH10</span>
        <span>Same-day delivery before 10am orders</span>
        <span>100% fresh guarantee or full refund</span>
        <span>New arrivals every Monday &amp; Thursday</span>
    </div>
</div>

<main id="main-content">
