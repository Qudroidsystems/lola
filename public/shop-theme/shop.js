/* Lola storefront: AJAX cart, wishlist, live search, toasts. */
(function () {
    'use strict';
    var S = window.Shop || {};

    function toast(msg, type, link) {
        var box = document.getElementById('toastBox');
        if (!box || !msg) return;
        var t = document.createElement('div');
        t.className = 'shop-toast ' + (type || '');
        t.innerHTML = '<i class="' + (type === 'error' ? 'ri-error-warning-line' : 'ri-checkbox-circle-line') + '"></i><span></span>';
        t.querySelector('span').textContent = msg;
        if (link) { var a = document.createElement('a'); a.href = link.href; a.textContent = link.text; t.appendChild(a); }
        box.appendChild(t);
        setTimeout(function () { t.style.transition = 'opacity .3s'; t.style.opacity = 0; setTimeout(function () { t.remove(); }, 300); }, 4200);
    }
    S.toast = toast;

    function request(url, method, body) {
        return fetch(url, {
            method: method || 'GET',
            credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': S.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: body ? JSON.stringify(body) : undefined
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (d) {
                if (r.status === 401) { location.href = S.loginUrl; throw new Error('Please sign in'); }
                if (!r.ok) { var m = d.message || 'Something went wrong.'; if (d.errors) m = Object.values(d.errors).flat().join(' '); throw new Error(m); }
                return d;
            });
        });
    }
    S.request = request;

    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

    function updateCart(d) {
        document.querySelectorAll('.js-cart-count').forEach(function (b) {
            b.textContent = d.cart_count; b.classList.toggle('d-none', !d.cart_count);
            b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump');
        });
        document.querySelectorAll('.js-cart-count-text').forEach(function (b) { b.textContent = '(' + d.cart_count + ')'; });
        if (d.formatted) document.querySelectorAll('.js-cart-subtotal').forEach(function (b) { b.textContent = d.formatted.subtotal; });
        var box = document.getElementById('miniCartItems');
        if (box && d.items) {
            if (!d.items.length) {
                box.innerHTML = '<div class="text-center py-5"><i class="ri-shopping-bag-3-line display-5 text-muted"></i><p class="mt-2 mb-3">Your bag is empty.</p></div>';
            } else {
                box.innerHTML = d.items.map(function (i) {
                    return '<div class="mini-line"><a href="' + i.url + '"><img src="' + i.image + '" alt=""></a><div class="flex-grow-1 min-w-0"><a href="' + i.url + '" class="d-block fw-medium text-truncate">' + esc(i.name) + '</a><div class="small text-muted">' + i.quantity + ' × ' + esc(i.price) + '</div></div><button class="btn btn-sm btn-link text-muted js-cart-remove" data-id="' + i.product_id + '" aria-label="Remove"><i class="ri-close-line"></i></button></div>';
                }).join('');
            }
        }
        document.dispatchEvent(new CustomEvent('cart:updated', { detail: d }));
    }
    S.updateCart = updateCart;

    S.addToCart = function (id, qty, btn) {
        if (btn) { btn.disabled = true; btn.dataset.html = btn.innerHTML; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
        return request(S.cartUrl, 'POST', { product_id: id, quantity: qty || 1 }).then(function (d) {
            updateCart(d);
            toast(d.message, '', { href: S.cartBase, text: 'View bag' });
            return d;
        }).catch(function (e) { toast(e.message, 'error'); throw e; })
          .finally(function () { if (btn) { btn.disabled = false; btn.innerHTML = btn.dataset.html; } });
    };

    document.addEventListener('click', function (e) {
        var add = e.target.closest('.js-add');
        if (add) { e.preventDefault(); S.addToCart(add.dataset.id, 1, add).catch(function () {}); return; }

        var rm = e.target.closest('.js-cart-remove');
        if (rm) {
            e.preventDefault();
            request(S.cartBase + '/' + rm.dataset.id, 'DELETE').then(function (d) {
                updateCart(d);
                var row = document.querySelector('[data-cart-line="' + rm.dataset.id + '"]');
                if (row) row.remove();
            }).catch(function (err) { toast(err.message, 'error'); });
            return;
        }

        var wish = e.target.closest('.js-wish');
        if (wish) {
            e.preventDefault();
            if (!S.signedIn) { location.href = S.loginUrl; return; }
            request(S.wishlistUrl, 'POST', { product_id: wish.dataset.id, toggle: true }).then(function (d) {
                document.querySelectorAll('.js-wish[data-id="' + wish.dataset.id + '"]').forEach(function (b) { b.classList.toggle('saved', d.saved); var i = b.querySelector('i'); if (i) i.className = d.saved ? 'ri-heart-3-fill' : 'ri-heart-3-line'; });
                document.querySelectorAll('.js-wish-count').forEach(function (b) { b.textContent = d.count; b.classList.toggle('d-none', !d.count); });
                toast(d.message);
            }).catch(function (err) { toast(err.message, 'error'); });
        }
    });

    // Live search
    var input = document.getElementById('liveSearch'), results = document.getElementById('liveResults'), timer;
    if (input && results) {
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            if (q.length < 2) { results.classList.remove('show'); return; }
            timer = setTimeout(function () {
                request(input.dataset.url + '?q=' + encodeURIComponent(q)).then(function (d) {
                    if (!d.results.length) { results.innerHTML = '<div class="p-3 small text-muted">No matches — press Enter to search everything.</div>'; }
                    else results.innerHTML = d.results.map(function (r) {
                        return '<a href="' + r.url + '"><img src="' + r.image + '" alt=""><span class="flex-grow-1">' + esc(r.name) + '</span><b>' + esc(r.price) + '</b></a>';
                    }).join('');
                    results.classList.add('show');
                }).catch(function () {});
            }, 220);
        });
        document.addEventListener('click', function (e) { if (!e.target.closest('.search-box')) results.classList.remove('show'); });
        var bar = document.getElementById('searchBar');
        if (bar) bar.addEventListener('shown.bs.collapse', function () { input.focus(); });
    }

    // Sticky header shadow
    var header = document.getElementById('siteHeader');
    window.addEventListener('scroll', function () { if (header) header.classList.toggle('scrolled', window.scrollY > 10); }, { passive: true });

    // Flash messages
    document.addEventListener('DOMContentLoaded', function () {
        var f = S.flash || {};
        if (f.success) toast(f.success);
        if (f.info) toast(f.info);
        if (f.warning) toast(f.warning);
        if (f.error) toast(f.error, 'error');
    });

    // Prevent double submits
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f.hasAttribute('data-once')) return;
        if (f.dataset.sent) { e.preventDefault(); return; }
        f.dataset.sent = '1';
        var b = f.querySelector('button[type=submit]');
        if (b) { b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + (b.dataset.loading || 'Please wait…'); }
    });

    window.Shop = S;
})();
