/**
 * FreshCart — main.js
 * Handles: Cart AJAX, Toast notifications, Hero slider,
 *          Qty controls, Back to top, Mobile nav,
 *          Payment toggle, Countdown timer, Lazy images
 */

'use strict';

/* ═══════════════════════════════════════════════════════════
   TOAST NOTIFICATIONS
   ═══════════════════════════════════════════════════════════ */
const Toast = {
    container: null,

    init() {
        this.container = document.getElementById('toastContainer');
    },

    show(message, type = 'success', duration = 3000) {
        if (!this.container) return;

        const icons = {
            success: '✓',
            error:   '✕',
            warning: '⚠',
            info:    'ℹ'
        };

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <span class="toast-icon">${icons[type] || icons.info}</span>
            <span>${message}</span>
        `;

        this.container.appendChild(toast);

        setTimeout(() => {
            toast.classList.add('removing');
            toast.addEventListener('animationend', () => toast.remove());
        }, duration);
    },

    success(msg, dur) { this.show(msg, 'success', dur); },
    error(msg, dur)   { this.show(msg, 'error',   dur); },
    warning(msg, dur) { this.show(msg, 'warning', dur); },
    info(msg, dur)    { this.show(msg, 'info',    dur); }
};

/* ═══════════════════════════════════════════════════════════
   SPINNER
   ═══════════════════════════════════════════════════════════ */
const Spinner = {
    overlay: null,
    init()  { this.overlay = document.getElementById('spinnerOverlay'); },
    show()  { this.overlay?.classList.add('show'); },
    hide()  { this.overlay?.classList.remove('show'); }
};

/* ═══════════════════════════════════════════════════════════
   CART
   ═══════════════════════════════════════════════════════════ */
const Cart = {

    // Update the cart count pill in header
    updateCount(count) {
        const el = document.getElementById('cartCount');
        if (!el) return;
        el.textContent = count;
        el.classList.remove('bump');
        void el.offsetWidth; // reflow to restart animation
        el.classList.add('bump');
    },

    // Add to cart — called by "Add to Cart" buttons
    async add(productId, qty = 1, btn = null) {
        if (btn) {
            btn.disabled = true;
            const original = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-inline"></span>';

            try {
                const res  = await fetch('/ajax/add_to_cart.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body:    `product_id=${productId}&qty=${qty}`
                });
                const data = await res.json();

                if (data.success) {
                    this.updateCount(data.cartCount);
                    Toast.success(data.message || 'Added to cart!');
                } else {
                    Toast.error(data.message || 'Could not add to cart.');
                }
            } catch (e) {
                Toast.error('Network error. Please try again.');
            } finally {
                btn.disabled  = false;
                btn.innerHTML = original;
            }
        }
    },

    // Update qty — called by qty +/- controls on cart page
    async updateQty(productId, qty) {
        try {
            const res  = await fetch('/ajax/update_cart.php', {
                method:  'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body:    `product_id=${productId}&qty=${qty}`
            });
            const data = await res.json();

            if (data.success) {
                this.updateCount(data.cartCount);
                this.refreshCartTotals(data);
                return data;
            } else {
                Toast.error(data.message || 'Could not update cart.');
            }
        } catch (e) {
            Toast.error('Network error.');
        }
        return null;
    },

    // Remove item — called by ✕ button on cart page
    async remove(productId, rowEl) {
        if (rowEl) {
            rowEl.classList.add('cart-row-removing');
            await new Promise(r => setTimeout(r, 350));
            rowEl.remove();
        }

        try {
            const res  = await fetch('/ajax/remove_from_cart.php', {
                method:  'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body:    `product_id=${productId}`
            });
            const data = await res.json();

            if (data.success) {
                this.updateCount(data.cartCount);
                this.refreshCartTotals(data);
                Toast.info('Item removed from cart.');

                // Show empty state if cart is now empty
                if (data.cartCount === 0) {
                    const tableWrap = document.querySelector('.cart-table');
                    if (tableWrap) {
                        tableWrap.innerHTML = `
                            <div class="empty-state">
                                <div class="empty-icon">🛒</div>
                                <div class="empty-title">Your cart is empty</div>
                                <div class="empty-sub">Add some fresh products to get started!</div>
                                <a href="/index.php" class="btn btn-primary btn-md btn-pill">Shop Now</a>
                            </div>`;
                    }
                }
            }
        } catch (e) {
            Toast.error('Network error.');
        }
    },

    // Refresh subtotal / tax / total display on cart page
    refreshCartTotals(data) {
        const set = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };
        if (data.subtotal !== undefined) set('cartSubtotal', '₹' + parseFloat(data.subtotal).toFixed(2));
        if (data.tax      !== undefined) set('cartTax',      '₹' + parseFloat(data.tax).toFixed(2));
        if (data.total    !== undefined) set('cartTotal',    '₹' + parseFloat(data.total).toFixed(2));
        if (data.discount !== undefined && data.discount > 0) {
            set('cartDiscount', '−₹' + parseFloat(data.discount).toFixed(2));
        }
    },

    // Apply coupon code
    async applyCoupon(code, btn) {
        if (!code.trim()) { Toast.warning('Enter a coupon code.'); return; }

        btn.disabled = true;
        const original = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-inline"></span>';

        try {
            const res  = await fetch('/ajax/apply_coupon.php', {
                method:  'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body:    `code=${encodeURIComponent(code.trim().toUpperCase())}`
            });
            const data = await res.json();

            if (data.success) {
                Toast.success(data.message || `Coupon applied! You saved ₹${data.discount}`);
                this.refreshCartTotals(data);
                // Show coupon badge
                const input = document.getElementById('couponInput');
                if (input) {
                    input.disabled = true;
                    input.value    = code.toUpperCase();
                }
                btn.innerHTML = '✓ Applied';
                btn.classList.add('btn-outline');
                btn.classList.remove('btn-primary');
                return;
            } else {
                Toast.error(data.message || 'Invalid coupon code.');
            }
        } catch (e) {
            Toast.error('Network error.');
        }

        btn.disabled  = false;
        btn.innerHTML = original;
    }
};

/* ═══════════════════════════════════════════════════════════
   HERO SLIDER
   ═══════════════════════════════════════════════════════════ */
const Slider = {
    track:    null,
    dots:     null,
    total:    0,
    current:  0,
    timer:    null,
    interval: 3500,

    init() {
        this.track = document.getElementById('sliderTrack');
        this.dots  = document.getElementById('sliderDots');
        if (!this.track) return;

        this.total = this.track.children.length;
        if (this.total <= 1) return;

        // Build dots
        if (this.dots) {
            this.dots.innerHTML = '';
            for (let i = 0; i < this.total; i++) {
                const d = document.createElement('button');
                d.className = 'slider-dot' + (i === 0 ? ' active' : '');
                d.setAttribute('aria-label', `Slide ${i + 1}`);
                d.addEventListener('click', () => { this.go(i); this.resetTimer(); });
                this.dots.appendChild(d);
            }
        }

        // Prev / next buttons
        document.getElementById('sliderPrev')?.addEventListener('click', () => {
            this.go(this.current - 1); this.resetTimer();
        });
        document.getElementById('sliderNext')?.addEventListener('click', () => {
            this.go(this.current + 1); this.resetTimer();
        });

        // Touch / swipe support
        let startX = 0;
        this.track.addEventListener('touchstart', e => { startX = e.touches[0].clientX; }, { passive: true });
        this.track.addEventListener('touchend',   e => {
            const diff = startX - e.changedTouches[0].clientX;
            if (Math.abs(diff) > 50) {
                diff > 0 ? this.go(this.current + 1) : this.go(this.current - 1);
                this.resetTimer();
            }
        });

        this.start();
    },

    go(n) {
        this.current = ((n % this.total) + this.total) % this.total;
        this.track.style.transform = `translateX(-${this.current * 100}%)`;
        this.dots?.querySelectorAll('.slider-dot').forEach((d, i) =>
            d.classList.toggle('active', i === this.current)
        );
    },

    start() {
        this.timer = setInterval(() => this.go(this.current + 1), this.interval);
    },

    resetTimer() {
        clearInterval(this.timer);
        this.start();
    }
};

/* ═══════════════════════════════════════════════════════════
   QTY CONTROLS (product detail + cart page)
   ═══════════════════════════════════════════════════════════ */
function initQtyControls() {
    document.querySelectorAll('.qty-control').forEach(wrap => {
        const minusBtn = wrap.querySelector('.qty-minus');
        const plusBtn  = wrap.querySelector('.qty-plus');
        const numEl    = wrap.querySelector('.qty-num');
        if (!minusBtn || !plusBtn || !numEl) return;

        const min  = parseInt(wrap.dataset.min  || 1);
        const max  = parseInt(wrap.dataset.max  || 999);
        const pid  = wrap.dataset.productId;
        const mode = wrap.dataset.mode; // 'product' or 'cart'

        function update(val) {
            val = Math.max(min, Math.min(max, val));
            numEl.textContent  = val;
            minusBtn.disabled  = val <= min;
            plusBtn.disabled   = val >= max;

            if (mode === 'cart' && pid) {
                Cart.updateQty(pid, val).then(data => {
                    if (data) {
                        // Update line total for this row
                        const row      = wrap.closest('tr');
                        const lineTotalEl = row?.querySelector('.cart-item-total');
                        if (lineTotalEl && data.lineTotal !== undefined) {
                            lineTotalEl.textContent = '₹' + parseFloat(data.lineTotal).toFixed(2);
                        }
                    }
                });
            }
        }

        minusBtn.addEventListener('click', () => update(parseInt(numEl.textContent) - 1));
        plusBtn.addEventListener('click',  () => update(parseInt(numEl.textContent) + 1));

        // Initialise disabled states
        update(parseInt(numEl.textContent));
    });
}

/* ═══════════════════════════════════════════════════════════
   ADD TO CART BUTTONS
   ═══════════════════════════════════════════════════════════ */
function initAddToCartButtons() {
    document.querySelectorAll('[data-add-to-cart]').forEach(btn => {
        btn.addEventListener('click', function () {
            const pid = this.dataset.addToCart;
            // Try to get qty from nearest qty control
            const qtyEl = this.closest('[data-qty-wrap]')?.querySelector('.qty-num')
                       || document.querySelector('.qty-control .qty-num');
            const qty = qtyEl ? parseInt(qtyEl.textContent) : 1;
            Cart.add(pid, qty, this);
        });
    });
}

/* ═══════════════════════════════════════════════════════════
   WISHLIST BUTTONS
   ═══════════════════════════════════════════════════════════ */
function initWishlistButtons() {
    document.querySelectorAll('[data-wishlist]').forEach(btn => {
        btn.addEventListener('click', async function (e) {
            e.preventDefault();
            const pid = this.dataset.wishlist;

            try {
                const res  = await fetch('/ajax/toggle_wishlist.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body:    `product_id=${pid}`
                });
                const data = await res.json();

                if (data.success) {
                    this.classList.toggle('active', data.wishlisted);
                    Toast.success(data.wishlisted ? '♥ Added to wishlist' : '♡ Removed from wishlist');
                } else if (data.redirect) {
                    window.location.href = '/login.php?redirect=' + encodeURIComponent(window.location.pathname);
                } else {
                    Toast.error(data.message || 'Could not update wishlist.');
                }
            } catch (e) {
                Toast.error('Network error.');
            }
        });
    });
}

/* ═══════════════════════════════════════════════════════════
   CART PAGE — REMOVE BUTTONS
   ═══════════════════════════════════════════════════════════ */
function initCartRemoveButtons() {
    document.querySelectorAll('[data-remove-cart]').forEach(btn => {
        btn.addEventListener('click', function () {
            const pid = this.dataset.removeCart;
            const row = this.closest('tr');
            Cart.remove(pid, row);
        });
    });
}

/* ═══════════════════════════════════════════════════════════
   COUPON CODE
   ═══════════════════════════════════════════════════════════ */
function initCouponForm() {
    const btn   = document.getElementById('applyCouponBtn');
    const input = document.getElementById('couponInput');
    if (!btn || !input) return;

    btn.addEventListener('click', () => Cart.applyCoupon(input.value, btn));
    input.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); Cart.applyCoupon(input.value, btn); }
    });
}

/* ═══════════════════════════════════════════════════════════
   PAYMENT METHOD TOGGLE (checkout page)
   ═══════════════════════════════════════════════════════════ */
function initPaymentToggle() {
    document.querySelectorAll('.payment-option').forEach(opt => {
        opt.addEventListener('click', function () {
            // Deselect all
            document.querySelectorAll('.payment-option').forEach(o => {
                o.classList.remove('selected');
                const sub = o.nextElementSibling;
                if (sub?.classList.contains('payment-sub-fields')) sub.classList.remove('show');
            });

            // Select clicked
            this.classList.add('selected');
            const subFields = this.nextElementSibling;
            if (subFields?.classList.contains('payment-sub-fields')) {
                subFields.classList.add('show');
            }

            // Update hidden radio value
            const val = this.dataset.payment;
            const radio = document.getElementById('paymentMethodInput');
            if (radio) radio.value = val;
        });
    });
}

/* ═══════════════════════════════════════════════════════════
   CHECKOUT FORM VALIDATION
   ═══════════════════════════════════════════════════════════ */
function initCheckoutValidation() {
    const form = document.getElementById('checkoutForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        let valid = true;

        // Clear previous errors
        form.querySelectorAll('.form-error').forEach(el => el.remove());
        form.querySelectorAll('.form-input.error').forEach(el => el.classList.remove('error'));

        const required = form.querySelectorAll('[data-required]');
        required.forEach(input => {
            if (!input.value.trim()) {
                valid = false;
                input.classList.add('error');
                const err = document.createElement('div');
                err.className   = 'form-error';
                err.textContent = input.dataset.required || 'This field is required.';
                input.insertAdjacentElement('afterend', err);
            }
        });

        // Email validation
        const emailInput = form.querySelector('[data-validate="email"]');
        if (emailInput && emailInput.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value)) {
            valid = false;
            emailInput.classList.add('error');
        }

        // Phone validation
        const phoneInput = form.querySelector('[data-validate="phone"]');
        if (phoneInput && phoneInput.value && !/^\d{10}$/.test(phoneInput.value.replace(/\D/g, ''))) {
            valid = false;
            phoneInput.classList.add('error');
        }

        // Payment method check
        const payMethod = document.getElementById('paymentMethodInput');
        if (payMethod && !payMethod.value) {
            valid = false;
            Toast.error('Please select a payment method.');
        }

        if (!valid) {
            e.preventDefault();
            // Scroll to first error
            const firstError = form.querySelector('.error');
            if (firstError) firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
}

/* ═══════════════════════════════════════════════════════════
   REGISTER / LOGIN FORM VALIDATION
   ═══════════════════════════════════════════════════════════ */
function initAuthValidation() {
    // Register: confirm password match
    const confirmInput = document.getElementById('confirmPassword');
    const passInput    = document.getElementById('password');
    if (confirmInput && passInput) {
        confirmInput.addEventListener('input', function () {
            if (this.value && this.value !== passInput.value) {
                this.classList.add('error');
            } else {
                this.classList.remove('error');
            }
        });
    }

    // Show/hide password toggle
    document.querySelectorAll('[data-toggle-password]').forEach(btn => {
        btn.addEventListener('click', function () {
            const target = document.getElementById(this.dataset.togglePassword);
            if (!target) return;
            const isPass = target.type === 'password';
            target.type  = isPass ? 'text' : 'password';
            this.textContent = isPass ? '🙈' : '👁';
        });
    });
}

/* ═══════════════════════════════════════════════════════════
   COUNTDOWN TIMER (deals page)
   ═══════════════════════════════════════════════════════════ */
function initCountdown() {
    const hoursEl   = document.getElementById('cdHours');
    const minsEl    = document.getElementById('cdMins');
    const secsEl    = document.getElementById('cdSecs');
    if (!hoursEl) return;

    // Count down to end of current day
    function tick() {
        const now  = new Date();
        const end  = new Date();
        end.setHours(23, 59, 59, 0);
        const diff = Math.max(0, Math.floor((end - now) / 1000));

        const h = Math.floor(diff / 3600);
        const m = Math.floor((diff % 3600) / 60);
        const s = diff % 60;

        hoursEl.textContent = String(h).padStart(2, '0');
        minsEl.textContent  = String(m).padStart(2, '0');
        secsEl.textContent  = String(s).padStart(2, '0');
    }

    tick();
    setInterval(tick, 1000);
}

/* ═══════════════════════════════════════════════════════════
   FILTER CHIPS (category / search page)
   ═══════════════════════════════════════════════════════════ */
function initFilterChips() {
    document.querySelectorAll('.filter-chip').forEach(chip => {
        chip.addEventListener('click', function () {
            const group = this.dataset.group;
            if (group) {
                document.querySelectorAll(`.filter-chip[data-group="${group}"]`)
                    .forEach(c => c.classList.remove('active'));
            }
            this.classList.toggle('active');
        });
    });

    // Sort select — auto-submit
    const sortSelect = document.querySelector('.sort-select[data-auto-submit]');
    sortSelect?.addEventListener('change', function () {
        const url = new URL(window.location.href);
        url.searchParams.set('sort', this.value);
        window.location.href = url.toString();
    });
}

/* ═══════════════════════════════════════════════════════════
   BACK TO TOP
   ═══════════════════════════════════════════════════════════ */
function initBackToTop() {
    const btn = document.getElementById('backToTop');
    if (!btn) return;

    window.addEventListener('scroll', () => {
        btn.classList.toggle('visible', window.scrollY > 400);
    }, { passive: true });

    btn.addEventListener('click', () =>
        window.scrollTo({ top: 0, behavior: 'smooth' })
    );
}

/* ═══════════════════════════════════════════════════════════
   MOBILE NAV
   ═══════════════════════════════════════════════════════════ */
function initMobileNav() {
    const hamburger = document.getElementById('hamburgerBtn');
    const mobileNav = document.getElementById('mobileNav');
    const closeBtn  = document.getElementById('mobileNavClose');
    if (!hamburger || !mobileNav) return;

    function open() {
        mobileNav.classList.add('open');
        hamburger.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    }
    function close() {
        mobileNav.classList.remove('open');
        hamburger.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    hamburger.addEventListener('click', open);
    closeBtn?.addEventListener('click', close);
    // Close on overlay click
    mobileNav.addEventListener('click', e => { if (e.target === mobileNav) close(); });
    // Close on ESC
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
}

/* ═══════════════════════════════════════════════════════════
   LAZY LOAD IMAGES
   ═══════════════════════════════════════════════════════════ */
function initLazyImages() {
    if (!('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                const src = img.dataset.src;
                if (src) {
                    img.src = src;
                    img.removeAttribute('data-src');
                    img.classList.add('loaded');
                }
                observer.unobserve(img);
            }
        });
    }, { rootMargin: '100px' });

    document.querySelectorAll('img[data-src]').forEach(img => observer.observe(img));
}

/* ═══════════════════════════════════════════════════════════
   MODAL HELPERS
   ═══════════════════════════════════════════════════════════ */
const Modal = {
    open(id) {
        const overlay = document.getElementById(id);
        overlay?.classList.add('open');
        document.body.style.overflow = 'hidden';
    },
    close(id) {
        const overlay = document.getElementById(id);
        overlay?.classList.remove('open');
        document.body.style.overflow = '';
    },
    init() {
        // Close on overlay click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', e => {
                if (e.target === overlay) {
                    overlay.classList.remove('open');
                    document.body.style.overflow = '';
                }
            });
        });
        // Close buttons
        document.querySelectorAll('[data-modal-close]').forEach(btn => {
            btn.addEventListener('click', () => {
                const overlay = btn.closest('.modal-overlay');
                overlay?.classList.remove('open');
                document.body.style.overflow = '';
            });
        });
        // Open buttons
        document.querySelectorAll('[data-modal-open]').forEach(btn => {
            btn.addEventListener('click', () => this.open(btn.dataset.modalOpen));
        });
        // ESC key
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay.open').forEach(o => {
                    o.classList.remove('open');
                    document.body.style.overflow = '';
                });
            }
        });
    }
};

/* ═══════════════════════════════════════════════════════════
   NEWSLETTER FORM
   ═══════════════════════════════════════════════════════════ */
function initNewsletter() {
    const form = document.getElementById('newsletterForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const email = document.getElementById('newsletterEmail')?.value.trim();
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            Toast.error('Please enter a valid email address.');
            return;
        }
        Toast.success('🎉 Subscribed! Check your inbox for a welcome offer.');
        this.reset();
    });
}

/* ═══════════════════════════════════════════════════════════
   SEARCH AUTOCOMPLETE (basic)
   ═══════════════════════════════════════════════════════════ */
function initSearchAutocomplete() {
    const input = document.getElementById('headerSearchInput');
    if (!input) return;

    let timeout;
    input.addEventListener('input', function () {
        clearTimeout(timeout);
        const q = this.value.trim();
        if (q.length < 2) return;

        timeout = setTimeout(async () => {
            try {
                const res  = await fetch(`/ajax/search_suggest.php?q=${encodeURIComponent(q)}`);
                const data = await res.json();
                // Simple: just navigate on Enter, no dropdown for now
                // Full autocomplete can be added as enhancement
            } catch (e) { /* silent */ }
        }, 300);
    });
}

/* ═══════════════════════════════════════════════════════════
   ADMIN — STATUS UPDATE (orders page)
   ═══════════════════════════════════════════════════════════ */
function initAdminStatusUpdate() {
    document.querySelectorAll('.status-select[data-order-id]').forEach(sel => {
        sel.addEventListener('change', async function () {
            const orderId = this.dataset.orderId;
            const status  = this.value;

            try {
                const res  = await fetch('/admin/ajax/update_order_status.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body:    `order_id=${orderId}&status=${status}`
                });
                const data = await res.json();
                if (data.success) {
                    Toast.success(`Order #${orderId} status updated to ${status}`);
                    // Update badge in same row
                    const badge = this.closest('tr')?.querySelector('.status-badge');
                    if (badge) {
                        badge.className = `status-badge status-${status}`;
                        badge.textContent = status;
                    }
                } else {
                    Toast.error('Failed to update status.');
                }
            } catch (e) {
                Toast.error('Network error.');
            }
        });
    });
}

/* ═══════════════════════════════════════════════════════════
   CONFIRM DELETE (admin)
   ═══════════════════════════════════════════════════════════ */
function initConfirmDelete() {
    document.querySelectorAll('[data-confirm-delete]').forEach(btn => {
        btn.addEventListener('click', function (e) {
            const msg = this.dataset.confirmDelete || 'Are you sure you want to delete this?';
            if (!confirm(msg)) e.preventDefault();
        });
    });
}

/* ═══════════════════════════════════════════════════════════
   STAGGER ANIMATION — trigger on scroll
   ═══════════════════════════════════════════════════════════ */
function initScrollAnimations() {
    if (!('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animationPlayState = 'running';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.stagger-children > *').forEach(el => {
        el.style.animationPlayState = 'paused';
        observer.observe(el);
    });
}

/* ═══════════════════════════════════════════════════════════
   INIT ALL — runs on DOMContentLoaded
   ═══════════════════════════════════════════════════════════ */
document.addEventListener('DOMContentLoaded', () => {
    Toast.init();
    Spinner.init();
    Slider.init();
    Modal.init();

    initQtyControls();
    initAddToCartButtons();
    initWishlistButtons();
    initCartRemoveButtons();
    initCouponForm();
    initPaymentToggle();
    initCheckoutValidation();
    initAuthValidation();
    initCountdown();
    initFilterChips();
    initBackToTop();
    initMobileNav();
    initLazyImages();
    initNewsletter();
    initSearchAutocomplete();
    initAdminStatusUpdate();
    initConfirmDelete();
    initScrollAnimations();
});

/* ═══════════════════════════════════════════════════════════
   EXPOSE GLOBALS for inline use
   ═══════════════════════════════════════════════════════════ */
window.Toast  = Toast;
window.Spinner = Spinner;
window.Cart   = Cart;
window.Modal  = Modal;
