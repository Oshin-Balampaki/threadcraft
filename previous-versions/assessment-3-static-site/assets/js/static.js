/* ThreadCraft static site behaviour (plain JavaScript, no libraries).
   - Page guard: customer / vendor / admin pages need a (demo) login.
   - Cart kept in localStorage; product search, filter and sort done in the browser.
   - Forms are validated in the browser; nothing is sent to a server in this static version. */
(function () {
    'use strict';

    var script = document.currentScript;
    var ROOT = script.src.replace(/assets\/js\/static\.js.*$/, '');

    function store(kind) { try { return window[kind + 'Storage']; } catch (e) { return null; } }
    function get(key) { var s = store('session'); return s ? s.getItem(key) : null; }
    function set(key, val) { var s = store('session'); if (s) { s.setItem(key, val); } }
    function del(key) { var s = store('session'); if (s) { s.removeItem(key); } }
    function readCart() {
        try { return JSON.parse(localStorage.getItem('tc_cart') || '{}'); } catch (e) { return {}; }
    }
    function writeCart(cart) { try { localStorage.setItem('tc_cart', JSON.stringify(cart)); } catch (e) { /* storage blocked */ } }
    function money(n) { return 'Rs. ' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function productById(id) {
        for (var i = 0; i < TC_PRODUCTS.length; i++) { if (TC_PRODUCTS[i].id === Number(id)) { return TC_PRODUCTS[i]; } }
        return null;
    }
    function el(tag, attrs, html) {
        var e = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (k) { e.setAttribute(k, attrs[k]); });
        if (html) { e.innerHTML = html; }
        return e;
    }
    function esc(t) { return String(t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

    /* 1. Page guard: runs before the page is drawn */
    var body = null;
    var need = (location.pathname.match(/\/(vendor|admin)\//) || [])[1];
    var requires = need || null;
    // customer pages are marked with data-require, read once the DOM exists; vendor/admin are decided from the URL
    var isAuthPage = /\/(login|register)\.html$/.test(location.pathname);
    if (requires && !isAuthPage && get('tc_role') !== requires) {
        location.replace(ROOT + requires + '/login.html?next=' + encodeURIComponent(location.pathname.split('/').pop()));
        return;
    }

    document.addEventListener('DOMContentLoaded', function () {
        body = document.body;
        var main = document.getElementById('main');

        // customer pages guard (needs data-require)
        if (body.getAttribute('data-require') === 'customer' && get('tc_role') !== 'customer') {
            location.replace(ROOT + 'login.html?next=' + encodeURIComponent(location.pathname.split('/').pop()));
            return;
        }

        function banner(type, text) {
            var old = main.querySelector('.alert.js-alert');
            if (old) { old.remove(); }
            var a = el('div', { 'class': 'alert alert-' + type + ' js-alert', role: type === 'error' ? 'alert' : 'status' });
            a.textContent = text;
            main.insertBefore(a, main.firstChild);
            window.scrollTo(0, 0);
        }

        /* 2. Navigation: reflect login state and cart size */
        function cartCount() {
            var c = readCart(), n = 0;
            Object.keys(c).forEach(function (k) { n += c[k]; });
            return n;
        }
        function refreshBadge() {
            document.querySelectorAll('.cart-badge').forEach(function (b) {
                b.textContent = cartCount();
                b.setAttribute('aria-label', cartCount() + ' items in cart');
            });
        }
        refreshBadge();
        var role = get('tc_role');
        if (!need && role === 'customer') {
            document.querySelectorAll('#main-nav a').forEach(function (a) {
                var h = a.getAttribute('href');
                if (/(^|\/)login\.html$/.test(h)) { a.textContent = 'My Account'; a.setAttribute('href', ROOT + 'dashboard.html'); }
                if (/(^|\/)register\.html$/.test(h) && !/vendor/.test(h)) { a.textContent = 'My Orders'; a.setAttribute('href', ROOT + 'orders.html'); }
            });
        }
        if (body.getAttribute('data-require') === 'customer') {
            // account pages: make sure the "Log out" button exists in the header (static pages were captured logged in)
            var nameSpan = document.querySelector('[data-user-name]');
            if (nameSpan && get('tc_name')) { nameSpan.textContent = get('tc_name'); }
        }
        document.querySelectorAll('a[data-logout]').forEach(function (a) {
            a.addEventListener('click', function () { del('tc_role'); del('tc_name'); });
        });

        /* 3. Product list: search, category filter and sort in the browser */
        var grid = document.getElementById('product-grid');
        if (grid) {
            var params = new URLSearchParams(location.search);
            var q = (params.get('q') || '').toLowerCase().trim();
            var cat = params.get('category') || '0';
            var sort = params.get('sort') || 'newest';
            document.getElementById('q').value = params.get('q') || '';
            document.getElementById('category').value = cat;
            document.getElementById('sort').value = sort;
            var cards = Array.prototype.slice.call(grid.querySelectorAll('.product-card'));
            cards.sort(function (a, b) {
                var A = a.dataset, B = b.dataset;
                if (sort === 'price_asc') { return A.price - B.price; }
                if (sort === 'price_desc') { return B.price - A.price; }
                if (sort === 'popular') { return B.views - A.views; }
                return B.created - A.created;
            });
            var shown = 0;
            cards.forEach(function (c) {
                var ok = (cat === '0' || c.dataset.category === cat) && (!q || c.textContent.toLowerCase().indexOf(q) !== -1);
                c.hidden = !ok;
                if (ok) { shown++; }
                grid.appendChild(c);
            });
            if (!shown) {
                grid.parentNode.insertBefore(el('p', { 'class': 'notice' }, 'No products match your search. Try a different word or category.'), grid);
            }
        }

        /* 4. Cart page */
        if (body.getAttribute('data-page') === 'cart') {
            var rows = document.getElementById('cart-rows');
            var render = function () {
                var cart = readCart(), total = 0, count = 0;
                rows.innerHTML = '';
                Object.keys(cart).forEach(function (id) {
                    var p = productById(id);
                    if (!p) { return; }
                    var sub = p.price * cart[id];
                    total += sub; count++;
                    var tr = el('tr', {}, '<td class="cell-product"><img src="' + ROOT + esc(p.image) + '" alt="" width="56" height="56"><span><a href="product-' + p.id + '.html">' + esc(p.title) + '</a><br><span class="muted small">by ' + esc(p.vendor) + '</span></span></td>' +
                        '<td>' + money(p.price) + '</td>' +
                        '<td><label class="sr-only" for="q' + p.id + '">Quantity for ' + esc(p.title) + '</label><input class="qty" id="q' + p.id + '" type="number" min="1" max="' + p.stock + '" value="' + cart[id] + '" data-id="' + p.id + '"></td>' +
                        '<td>' + money(sub) + '</td>' +
                        '<td><button class="btn btn-small btn-danger" type="button" data-remove="' + p.id + '">Remove</button></td>');
                    rows.appendChild(tr);
                });
                document.getElementById('cart-total').textContent = money(total);
                document.getElementById('cart-empty').hidden = count > 0;
                document.getElementById('cart-form').querySelector('.table-wrap').hidden = count === 0;
                document.getElementById('cart-checkout').hidden = count === 0;
                refreshBadge();
            };
            rows.addEventListener('click', function (e) {
                var id = e.target.getAttribute('data-remove');
                if (id) { var c = readCart(); delete c[id]; writeCart(c); render(); }
            });
            rows.addEventListener('change', function (e) {
                var id = e.target.getAttribute('data-id');
                if (id) {
                    var c = readCart(), p = productById(id), v = parseInt(e.target.value, 10) || 1;
                    c[id] = Math.max(1, Math.min(v, p.stock));
                    writeCart(c); render();
                }
            });
            render();
        }

        /* 5. Checkout summary */
        var list = document.getElementById('summary-list');
        if (list) {
            var cart = readCart(), total = 0, any = false;
            Object.keys(cart).forEach(function (id) {
                var p = productById(id);
                if (!p) { return; }
                any = true; total += p.price * cart[id];
                list.appendChild(el('li', {}, '<span>' + cart[id] + ' &times; ' + esc(p.title) + '<br><span class="muted small">' + esc(p.vendor) + '</span></span><strong>' + money(p.price * cart[id]) + '</strong>'));
            });
            document.getElementById('summary-total').textContent = money(total);
            document.getElementById('place-order').textContent = 'Place order (' + money(total) + ')';
            if (!any) { banner('info', 'Your cart is empty. Add something from the shop first.'); }
        }

        /* 6. Vendor product form: fill the fields when editing (?id=N) */
        if (body.getAttribute('data-page') === 'product-form') {
            var pid = new URLSearchParams(location.search).get('id');
            var p = pid ? productById(pid) : null;
            if (p) {
                document.querySelector('h1').textContent = 'Edit product';
                ['title', 'description', 'price', 'stock', 'image_url', 'category_id', 'status'].forEach(function (f) {
                    var field = document.querySelector('[name="' + f + '"]');
                    if (!field) { return; }
                    var v = { title: p.title, description: p.description, price: p.price, stock: p.stock, image_url: p.image, category_id: p.categoryId, status: p.status }[f];
                    field.value = v;
                });
            }
        }

        /* 7. Login notices from redirects */
        var qs = new URLSearchParams(location.search);
        if (qs.get('registered')) { banner('success', 'Registration complete (demo). You can now log in.'); }
        if (qs.get('next') && /login\.html$/.test(location.pathname)) { banner('info', 'Please log in to continue.'); }

        /* 8. Form handling */
        document.querySelectorAll('form[data-static]').forEach(function (form) {
            var kind = form.getAttribute('data-static');
            if (form.getAttribute('method') === 'get') { return; } // search/filter forms submit normally
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!form.checkValidity()) { form.reportValidity(); return; }
                var f = function (n) { var x = form.elements[n]; return x ? x.value.trim() : ''; };
                if (kind === 'cart-add') {
                    var id = f('product_id'), qty = parseInt(f('qty'), 10) || 1, cart = readCart(), p = productById(id);
                    cart[id] = Math.min((cart[id] || 0) + qty, p.stock);
                    writeCart(cart); refreshBadge();
                    banner('success', '"' + p.title + '" was added to your cart.');
                } else if (kind === 'login' || kind === 'vendor-login' || kind === 'admin-login') {
                    var r = kind === 'login' ? 'customer' : kind.split('-')[0], found = null;
                    TC_USERS[r].forEach(function (u) { if (u[0] === f('email').toLowerCase()) { found = u; } });
                    if (!found || f('password') !== TC_DEMO_PASSWORD) {
                        banner('error', 'Those details do not match any ' + r + ' account.');
                        return;
                    }
                    set('tc_role', r); set('tc_name', found[1]);
                    var next = new URLSearchParams(location.search).get('next');
                    location.href = (next && /^[a-z0-9-]+\.html$/.test(next)) ? next : (r === 'customer' ? 'dashboard.html' : 'dashboard.html');
                } else if (kind === 'register' || kind === 'vendor-register') {
                    var pw = f('password');
                    if (pw.length < 8 || !/[A-Za-z]/.test(pw) || !/[0-9]/.test(pw)) {
                        banner('error', 'Password must be at least 8 characters and include a letter and a number.');
                        return;
                    }
                    if (form.elements.confirm_password && pw !== f('confirm_password')) {
                        banner('error', 'The two passwords do not match.');
                        return;
                    }
                    location.href = 'login.html?registered=1';
                } else if (kind === 'checkout') {
                    if (!cartCount()) { banner('error', 'Your cart is empty.'); return; }
                    var method = form.querySelector('[name="delivery_method"]:checked');
                    if (method && method.value === 'delivery' && !f('delivery_address')) { banner('error', 'Please enter a delivery address.'); return; }
                    writeCart({});
                    location.href = 'thankyou.html';
                } else {
                    banner('info', 'Demo only: the static version validates the form but does not save any data.');
                }
            });
        });
    });
})();
