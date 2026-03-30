<?php
// footer.php — Shared footer for all public pages
// Must be included AFTER main content is closed
?>

</main><!-- /#main-content -->

<!-- ════════════════════════════════════════════════════════
     NEWSLETTER SECTION
     ════════════════════════════════════════════════════════ -->
<section class="container">
    <div class="newsletter-section">
        <div class="newsletter-title">🌿 Stay Fresh, Stay Updated</div>
        <div class="newsletter-sub">Get weekly deals, new arrivals and seasonal offers straight to your inbox.</div>
        <form class="newsletter-form" id="newsletterForm" novalidate>
            <input
                type="email"
                class="form-input"
                placeholder="Enter your email address"
                id="newsletterEmail"
                required
                autocomplete="email"
            >
            <button type="submit" class="btn btn-primary btn-pill btn-md">
                Subscribe
            </button>
        </form>
    </div>
</section>

<!-- ════════════════════════════════════════════════════════
     SITE FOOTER
     ════════════════════════════════════════════════════════ -->
<footer class="site-footer">
    <div class="footer-main">

        <!-- Brand column -->
        <div class="footer-brand">
            <span class="footer-logo-name">🌿 FreshCart</span>
            <p>Your one-stop shop for fresh groceries, daily essentials, and household needs — delivered fast, right to your door.</p>
            <div style="margin-top:16px;display:flex;gap:12px;">
                <a href="#" aria-label="Facebook"  style="color:rgba(255,255,255,.3);font-size:1.1rem;transition:color .2s;" onmouseover="this.style.color='#1DB954'" onmouseout="this.style.color='rgba(255,255,255,.3)'">&#x1F426;</a>
                <a href="#" aria-label="Instagram" style="color:rgba(255,255,255,.3);font-size:1.1rem;transition:color .2s;" onmouseover="this.style.color='#1DB954'" onmouseout="this.style.color='rgba(255,255,255,.3)'">&#x1F4F7;</a>
                <a href="#" aria-label="Twitter"   style="color:rgba(255,255,255,.3);font-size:1.1rem;transition:color .2s;" onmouseover="this.style.color='#1DB954'" onmouseout="this.style.color='rgba(255,255,255,.3)'">&#x1F426;</a>
            </div>
        </div>

        <!-- Quick links -->
        <div>
            <div class="footer-col-title">Shop</div>
            <nav class="footer-links" aria-label="Shop links">
                <a href="/index.php">Home</a>
                <a href="/deals.php">🔥 Today's Deals</a>
                <a href="/category.php?slug=vegetables">Vegetables</a>
                <a href="/category.php?slug=fruits">Fruits</a>
                <a href="/category.php?slug=beverages">Beverages</a>
                <a href="/category.php?slug=snacks">Snacks</a>
            </nav>
        </div>

        <!-- Account links -->
        <div>
            <div class="footer-col-title">Account</div>
            <nav class="footer-links" aria-label="Account links">
                <?php if (isset($_SESSION['user'])): ?>
                    <a href="/orders.php">My Orders</a>
                    <a href="/profile.php">Profile</a>
                    <a href="/wishlist.php">Wishlist</a>
                    <a href="/track_order.php">Track Order</a>
                    <a href="/logout.php">Logout</a>
                <?php else: ?>
                    <a href="/login.php">Login</a>
                    <a href="/register.php">Register</a>
                    <a href="/track_order.php">Track Order</a>
                <?php endif; ?>
            </nav>
        </div>

        <!-- Contact -->
        <div>
            <div class="footer-col-title">Contact</div>
            <div class="footer-links">
                <span style="color:rgba(255,255,255,.45);font-size:.84rem;">📧 support@freshcart.in</span>
                <span style="color:rgba(255,255,255,.45);font-size:.84rem;">📞 +91 98765 43210</span>
                <span style="color:rgba(255,255,255,.45);font-size:.84rem;">🕐 Mon–Sat, 8am–8pm</span>
                <span style="color:rgba(255,255,255,.45);font-size:.84rem;">📍 Tiruchirappalli, TN</span>
            </div>
        </div>

    </div><!-- /.footer-main -->

    <div class="footer-bottom">
        <span>© <?= date('Y') ?> FreshCart. All rights reserved.</span>
        <span>Made with 💚 in Tiruchirappalli</span>
    </div>
</footer>

<!-- ════════════════════════════════════════════════════════
     BACK TO TOP BUTTON
     ════════════════════════════════════════════════════════ -->
<button class="back-to-top" id="backToTop" aria-label="Back to top" title="Back to top">
    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
        <path d="m18 15-6-6-6 6"/>
    </svg>
</button>

<!-- ════════════════════════════════════════════════════════
     MAIN JS
     ════════════════════════════════════════════════════════ -->
<script src="/assets/js/main.js"></script>

</body>
</html>
