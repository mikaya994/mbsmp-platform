/* MBSMP mobile SPA — vanilla JS, no build step, runs inside the Android WebView. */
(function () {
    'use strict';

    var t = I18N.t;
    var bootEl, topbarEl, viewEl, tabbarEl, sheetRoot, toastRoot;

    var S = {
        user: null, meta: null, lookups: null, dash: null,
        view: 'home', params: {}, stack: [],
        unread: 0, lastUnread: null, currency: 'TSh',
        homeRange: 'today', financeRange: 'today', financeTab: 'income',
        filters: { status: '', q: '' },
        requests: { items: [], meta: {}, page: 1, loading: false },
        income: { items: [], meta: {}, page: 1 },
        expenses: { items: [], meta: {}, page: 1 },
        customers: { items: [], meta: {}, page: 1, q: '' },
        businesses: { items: [], meta: {}, page: 1, q: '', status: '' },
        notifications: { items: [], meta: {}, page: 1 },
        busy: false
    };

    /* ------------------------------ tiny helpers ------------------------------ */
    function q(sel, root) { return (root || document).querySelector(sel); }
    function qa(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
    function esc(v) {
        return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function num(v) { var n = Number(v || 0); return isFinite(n) ? n : 0; }
    function money(v) {
        var n = num(v);
        var abs = Math.abs(n);
        var str = abs.toLocaleString('en-US', { minimumFractionDigits: abs % 1 === 0 ? 0 : 2, maximumFractionDigits: 2 });
        return (n < 0 ? '-' : '') + S.currency + ' ' + str;
    }
    var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    function pad2(n) { return n < 10 ? '0' + n : '' + n; }
    function fmtDate(iso, withTime) {
        if (!iso) { return '—'; }
        var d = new Date(iso);
        if (isNaN(d.getTime())) { return String(iso); }
        var out = d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear();
        if (withTime !== false) { out += ', ' + pad2(d.getHours()) + ':' + pad2(d.getMinutes()); }
        return out;
    }
    function todayStr() { var d = new Date(); return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()); }
    function nowTimeStr() { var d = new Date(); return pad2(d.getHours()) + ':' + pad2(d.getMinutes()); }
    function initials(name) {
        var parts = String(name || '?').trim().split(/\s+/).slice(0, 2);
        return parts.map(function (w) { return w.charAt(0).toUpperCase(); }).join('') || '?';
    }
    function sizeKb(bytes) { var b = num(bytes); return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
    function toast(msg, kind) {
        var el = document.createElement('div');
        el.className = 'toast' + (kind ? ' ' + kind : '');
        el.textContent = msg;
        toastRoot.appendChild(el);
        setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 2600);
    }

    var ICONS = {
        home: '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
        inbox: '<path d="M4 13h4l2 3h4l2-3h4"/><path d="M5 5h14l2 8v6H3v-6z"/>',
        wallet: '<path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2z"/><circle cx="16.5" cy="14.5" r="1"/>',
        bell: '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
        more: '<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',
        grid: '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        chev: '<path d="m9 6 6 6-6 6"/>',
        back: '<path d="m15 6-6 6 6 6"/>',
        plus: '<path d="M12 5v14M5 12h14"/>',
        in: '<path d="M7 17 17 7"/><path d="M8 7h9v9"/>',
        out: '<path d="M7 7l10 10"/><path d="M16 8v9H7"/>',
        user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 5.2a3.5 3.5 0 0 1 0 6.6"/><path d="M18.5 14.2a6 6 0 0 1 3 5.3"/>',
        building: '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 8h2M13 8h2M9 12h2M13 12h2M9 16h6"/>',
        logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        globe: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/>',
        lock: '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        download: '<path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M4 21h16"/>',
        upload: '<path d="M12 21V9"/><path d="m7 14 5-5 5 5"/><path d="M4 3h16"/>',
        check: '<path d="m4 12 5 5L20 6"/>',
        phone: '<path d="M5 4h4l2 5-2.5 1.5a12 12 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        file: '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/>',
        server: '<rect x="3" y="4" width="18" height="6" rx="2"/><rect x="3" y="14" width="18" height="6" rx="2"/><path d="M7 7h.01M7 17h.01"/>',
        refresh: '<path d="M20 11a8 8 0 0 0-14.9-3"/><path d="M4 4v4h4"/><path d="M4 13a8 8 0 0 0 14.9 3"/><path d="M20 20v-4h-4"/>',
        calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        note: '<path d="M4 5h16v14H4z"/><path d="M8 9h8M8 13h6"/>',
        edit: '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13 7 4 4"/>'
    };
    function ico(name, size) {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"' +
            (size ? ' width="' + size + '" height="' + size + '"' : '') + '>' + (ICONS[name] || '') + '</svg>';
    }
    function statusClass(s) {
        if (s === 'completed' || s === 'delivered' || s === 'payment_confirmed' || s === 'paid' || s === 'active') { return 'ok'; }
        if (s === 'pending_review' || s === 'awaiting_payment' || s === 'partially_paid') { return 'warn'; }
        if (s === 'rejected' || s === 'cancelled' || s === 'failed' || s === 'expired' || s === 'suspended') { return 'bad'; }
        if (s === 'in_progress' || s === 'under_review' || s === 'accepted') { return 'info'; }
        if (s === 'ready_for_delivery') { return 'brand'; }
        return 'grey';
    }
    function pill(status, label) {
        return '<span class="pill ' + statusClass(status) + '">' + esc(label || I18N.statusLabel(status)) + '</span>';
    }
    function errMessage(err) {
        if (!err) { return t('error_generic'); }
        if (err.code === 'business_expired') { return t('business_expired'); }
        if (err.code === 'business_suspended') { return t('business_suspended'); }
        if (err.errors) {
            var k = Object.keys(err.errors)[0];
            if (k && err.errors[k] && err.errors[k][0]) { return err.errors[k][0]; }
        }
        return err.message || t('error_generic');
    }

    /* ------------------------------ app shell ------------------------------ */
    function applyUser(user) {
        S.user = user;
        if (user.locale) { I18N.setLocale(user.locale); }
        if (user.business && user.business.currency) { S.currency = user.business.currency; }
        var brand = user.business && user.business.branding && user.business.branding.primary_color;
        if (brand && /^#[0-9a-fA-F]{3,8}$/.test(brand)) {
            document.documentElement.style.setProperty('--brand', brand);
            document.documentElement.style.setProperty('--brand-soft', hexToSoft(brand));
        }
    }
    function hexToSoft(hex) {
        var h = hex.replace('#', '');
        if (h.length === 3) { h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]; }
        var r = parseInt(h.slice(0, 2), 16), g = parseInt(h.slice(2, 4), 16), b = parseInt(h.slice(4, 6), 16);
        if (isNaN(r) || isNaN(g) || isNaN(b)) { return 'rgba(14,116,144,.12)'; }
        return 'rgba(' + r + ',' + g + ',' + b + ',.13)';
    }
    function tabs() {
        var u = S.user;
        var list = [{ id: 'home', label: t('nav_home'), icon: 'home' }];
        if (u.role === 'super_admin') {
            list.push({ id: 'businesses', label: t('nav_businesses'), icon: 'building' });
        } else {
            if (u.modules && u.modules.requests) { list.push({ id: 'requests', label: t('nav_requests'), icon: 'inbox' }); }
            if (u.modules && u.modules.finance) { list.push({ id: 'finance', label: t('nav_finance'), icon: 'wallet' }); }
        }
        list.push({ id: 'notifications', label: t('nav_alerts'), icon: 'bell' });
        list.push({ id: 'more', label: t('nav_more'), icon: 'more' });
        return list;
    }
    function setChrome(show) {
        topbarEl.hidden = !show;
        tabbarEl.hidden = !show;
        viewEl.hidden = false;
        root().classList.toggle('auth-mode', !show);
    }
    function root() { return document.getElementById('app'); }
    function renderTopbar() {
        var u = S.user;
        if (!u) { topbarEl.hidden = true; return; }
        var title = u.business ? u.business.name : t('platform');
        var sub = u.name + ' · ' + roleLabel(u.role);
        if (u.business) {
            var st = u.business.status || 'active';
            sub = u.name + ' · ' + (st === 'active' ? t('active') : (st === 'suspended' ? t('suspended') : t('expired')));
        }
        topbarEl.innerHTML =
            '<div class="avatar">' + esc(initials(u.name)) + '</div>' +
            '<div class="tb-text"><div class="tb-title">' + esc(title) + '</div><div class="tb-sub">' + esc(sub) + '</div></div>' +
            '<button class="tb-btn" data-action="bell">' + ico('bell') +
            (S.unread > 0 ? '<span class="badge-dot">' + (S.unread > 99 ? '99+' : S.unread) + '</span>' : '') + '</button>';
    }
    function renderTabbar() {
        var u = S.user;
        if (!u) { tabbarEl.hidden = true; return; }
        tabbarEl.hidden = false;
        var current = S.view === 'request' ? 'requests' : (S.view === 'customer' ? 'more' : (S.view === 'business' ? 'businesses' : S.view));
        tabbarEl.innerHTML = tabs().map(function (tab) {
            return '<button class="' + (tab.id === current ? 'active' : '') + '" data-action="tab" data-tab="' + tab.id + '">' +
                ico(tab.icon) + '<span>' + esc(tab.label) + '</span></button>';
        }).join('');
    }
    function roleLabel(role) {
        if (role === 'super_admin') { return t('role_super'); }
        if (role === 'business_admin') { return t('role_admin'); }
        return t('role_staff');
    }
    function updateBellBadge() {
        var bell = q('.tb-btn[data-action="bell"]', topbarEl);
        if (!bell) { return; }
        var old = q('.badge-dot', bell);
        if (old) { old.parentNode.removeChild(old); }
        if (S.unread > 0) {
            var b = document.createElement('span');
            b.className = 'badge-dot';
            b.textContent = S.unread > 99 ? '99+' : String(S.unread);
            bell.appendChild(b);
        }
    }
    function go(view, params, opts) {
        opts = opts || {};
        if (!opts.noStack && S.view !== view) {
            S.stack.push({ view: S.view, params: S.params });
            if (S.stack.length > 20) { S.stack.shift(); }
        }
        S.view = view;
        S.params = params || {};
        render();
        window.scrollTo(0, 0);
    }
    function back() {
        var prev = S.stack.pop();
        if (prev) {
            S.view = prev.view;
            S.params = prev.params;
        } else {
            S.view = 'home';
            S.params = {};
        }
        render();
        window.scrollTo(0, 0);
    }
    function refresh() { render(); }
    function loadingHtml() { return '<div class="center-load"><span class="spinner"></span>' + esc(t('loading')) + '</div>'; }
    function errorHtml(msg, action) {
        return '<div class="card" style="text-align:center;padding:26px 16px">' +
            '<div style="font-weight:700;margin-bottom:10px">' + esc(msg || t('error_generic')) + '</div>' +
            '<button class="btn brand sm" data-action="' + (action || 'refresh') + '">' + esc(t('retry')) + '</button></div>';
    }

    function render() {
        if (!S.user) { viewLogin(); return; }
        setChrome(true);
        renderTopbar();
        renderTabbar();
        var map = {
            home: viewHome, requests: viewRequests, request: viewRequest, finance: viewFinance,
            notifications: viewNotifications, more: viewMore, customers: viewCustomers,
            customer: viewCustomer, businesses: viewBusinesses, business: viewBusiness
        };
        (map[S.view] || viewHome)();
    }

    /* ------------------------------ login ------------------------------ */
    function viewLogin() {
        setChrome(false);
        var serversOpen = false;
        var html =
            '<div class="auth-wrap">' +
            '<div class="auth-brand">' +
            '<img src="img/logo.png" alt="MBSMP">' +
            '<h1>' + esc(t('login_title')) + '</h1>' +
            '<p>' + esc(t('login_subtitle')) + '</p>' +
            '<div class="lang-toggle">' +
            '<button type="button" data-action="login-lang" data-lang="en" class="' + (I18N.locale === 'en' ? 'on' : '') + '">English</button>' +
            '<button type="button" data-action="login-lang" data-lang="sw" class="' + (I18N.locale === 'sw' ? 'on' : '') + '">Kiswahili</button>' +
            '</div></div>' +
            '<form class="auth-card" id="loginForm" autocomplete="on">' +
            '<div id="loginError" class="form-error" hidden></div>' +
            '<label class="field"><span class="lbl">' + esc(t('login_id')) + '</span>' +
            '<input class="input" id="loginId" type="text" inputmode="email" autocapitalize="none" autocorrect="off" placeholder="' + esc(t('login_id_ph')) + '" required></label>' +
            '<label class="field"><span class="lbl">' + esc(t('password')) + '</span>' +
            '<input class="input" id="loginPw" type="password" placeholder="' + esc(t('password_ph')) + '" required></label>' +
            '<button class="btn brand block" type="submit" id="loginBtn">' + esc(t('sign_in')) + '</button>' +
            '<div style="text-align:center"><button type="button" class="server-toggle" id="forgotLink">' + esc(t('forgot_password')) + '</button></div>' +
            '<div style="text-align:center"><button type="button" class="server-toggle" id="serverToggle" style="color:var(--muted)">' + esc(t('server_settings')) + '</button></div>' +
            '<div class="server-box" id="serverBox" hidden>' +
            '<label class="field" style="margin-bottom:8px"><span class="lbl">' + esc(t('api_base')) + '</span>' +
            '<input class="input" id="apiBaseInput" type="url" autocapitalize="none" autocorrect="off" value="' + esc(API.state.base) + '"></label>' +
            '<button class="btn sm primary" type="button" id="saveServerBtn">' + esc(t('save_server')) + '</button>' +
            '<div class="form-note">' + esc(t('server_hint')) + '</div>' +
            '</div>' +
            '</form>' +
            '<div class="auth-foot">' + esc(t('app_name')) + ' · ' + esc(t('tagline')) + '</div>' +
            '</div>';
        viewEl.innerHTML = html;

        q('#serverToggle', viewEl).addEventListener('click', function () { q('#serverBox', viewEl).hidden = !q('#serverBox', viewEl).hidden; });
        q('#forgotLink', viewEl).addEventListener('click', function () { sheetForgotPassword(); });
        q('#saveServerBtn', viewEl).addEventListener('click', function () {
            API.setBase(q('#apiBaseInput', viewEl).value);
            toast(t('saved'), 'ok');
        });
        qa('[data-action="login-lang"]', viewEl).forEach(function (btn) {
            btn.addEventListener('click', function () {
                I18N.setLocale(btn.getAttribute('data-lang'));
                viewLogin();
            });
        });
        q('#loginForm', viewEl).addEventListener('submit', function (ev) {
            ev.preventDefault();
            var errBox = q('#loginError', viewEl);
            errBox.hidden = true;
            var btn = q('#loginBtn', viewEl);
            if (S.busy) { return; }
            S.busy = true;
            btn.disabled = true;
            btn.textContent = t('signing_in');
            API.setToken('');
            API.post('/auth/login', {
                login: q('#loginId', viewEl).value.trim(),
                password: q('#loginPw', viewEl).value,
                device_name: 'Android ' + (window.AndroidBridge ? AndroidBridge.appVersion() : 'web'),
                locale: I18N.locale
            }).then(function (res) {
                S.busy = false;
                API.setToken(res.token);
                S.meta = res.meta;
                applyUser(res.user);
                S.stack = [];
                S.view = 'home';
                S.params = {};
                S.dash = null;
                S.lookups = null;
                S.lastUnread = null;
                render();
                startPolling();
            }).catch(function (err) {
                S.busy = false;
                btn.disabled = false;
                btn.textContent = t('sign_in');
                errBox.textContent = err && err.errors && err.errors.login ? err.errors.login[0] : errMessage(err);
                errBox.hidden = false;
            });
        });
    }

    /* ------------------------------ home ------------------------------ */
    function viewHome() {
        viewEl.innerHTML = loadingHtml();
        var path = S.user.role === 'super_admin' ? '/super-admin/dashboard' : '/dashboard';
        API.get(path).then(function (res) {
            S.dash = res.data;
            if (typeof res.data.unread_notifications === 'number') { S.unread = res.data.unread_notifications; }
            renderHome();
        }).catch(function (err) { viewEl.innerHTML = errorHtml(errMessage(err)); });
    }
    function renderHome() {
        var d = S.dash;
        if (!d) { viewHome(); return; }
        if (d.role === 'super_admin') { renderSuperHome(d); return; }

        var u = S.user;
        var first = String(u.name || '').split(' ')[0];
        var html = '<div style="margin:2px 2px 12px"><div style="font-size:22px;font-weight:800;letter-spacing:-.02em">' +
            esc(t('greeting', { name: first })) + '</div>' +
            '<div style="font-size:13px;color:var(--muted)">' + esc(u.business ? u.business.name : '') + '</div></div>';

        if (u.business && u.business.status && u.business.status !== 'active') {
            html += '<div class="block-banner">' + esc(u.business.status === 'suspended' ? t('business_suspended') : t('business_expired')) + '</div>';
        }

        if (d.finance) {
            var cb = d.finance.cashbook;
            var fin = d.finance;
            html += '<div class="hero">' +
                '<div class="h-label">' + esc(t('cash_today')) + '</div>' +
                '<div class="h-value">' + esc(money(cb.closing)) + '</div>' +
                '<div class="h-sub">' + esc(t('opening')) + ' ' + esc(money(cb.opening)) + ' → ' + esc(t('closing_cash')) + '</div>' +
                '<div class="h-row">' +
                '<div class="h-cell"><div class="k">' + esc(t('income')) + '</div><div class="v pos">+' + esc(money(fin.ranges.today.income)) + '</div></div>' +
                '<div class="h-cell"><div class="k">' + esc(t('expenses')) + '</div><div class="v neg">-' + esc(money(fin.ranges.today.expenses + fin.ranges.today.stock_purchases)) + '</div></div>' +
                '</div></div>';

            html += '<div class="section-title"><h2>' + esc(t('finance_summary')) + '</h2></div>';
            html += '<div class="seg" style="margin-bottom:10px">' +
                ['today', 'week', 'month'].map(function (r) {
                    return '<button type="button" data-action="home-range" data-range="' + r + '" class="' + (S.homeRange === r ? 'on' : '') + '">' + esc(t(r)) + '</button>';
                }).join('') + '</div>';
            var rg = fin.ranges[S.homeRange];
            html += '<div class="grid-2">' +
                '<div class="tile"><div class="k">' + esc(t('income')) + '</div><div class="v" style="color:var(--ok)">' + esc(money(rg.income)) + '</div></div>' +
                '<div class="tile"><div class="k">' + esc(t('expenses')) + '</div><div class="v" style="color:var(--warn)">' + esc(money(rg.expenses)) + '</div></div>' +
                '<div class="tile accent"><div class="k">' + esc(t('profit')) + '</div><div class="v">' + esc(money(rg.profit)) + '</div></div>' +
                '<div class="tile"><div class="k">' + esc(t('outstanding')) + '</div><div class="v">' + esc(money(fin.outstanding)) + '</div></div>' +
                '</div>';
        }

        // stat tiles
        var stats = d.stats || {};
        html += '<div class="section-title"><h2>' + esc(t('requests')) + '</h2></div>';
        if (d.staff_view) {
            html += '<div class="grid-2">' +
                tile(t('stat_assigned'), stats.assigned, '') +
                tile(t('stat_active'), stats.active, 'accent') +
                tile(t('stat_completed'), stats.completed, '') +
                tile(t('stat_urgent'), stats.urgent, '') + '</div>';
        } else {
            html += '<div class="grid-3">' +
                tile(t('stat_pending'), stats.pending_requests, 'accent') +
                tile(t('stat_in_progress'), stats.in_progress_jobs, '') +
                tile(t('stat_completed'), stats.completed_jobs, '') + '</div>';
            html += '<div class="grid-3" style="margin-top:10px">' +
                tile(t('stat_total_requests'), stats.total_requests, '') +
                tile(t('stat_customers'), stats.customers, '') +
                tile(t('stat_staff'), stats.staff, '') + '</div>';
        }

        // quick actions
        var quick = '';
        if (u.modules && u.modules.income_record) {
            quick += '<button class="quick" data-action="quick-income"><span class="q-ic in">' + ico('in') + '</span>' + esc(t('record_income')) + '</button>';
        }
        if (u.modules && u.modules.expense_manage) {
            quick += '<button class="quick" data-action="quick-expense"><span class="q-ic out">' + ico('out') + '</span>' + esc(t('add_expense')) + '</button>';
        }
        if (quick) {
            html += '<div class="section-title"><h2>' + esc(t('quick_actions')) + '</h2></div><div class="quick-grid">' + quick + '</div>';
        }

        html += '<div class="section-title"><h2>' + esc(t('recent_requests')) + '</h2>' +
            '<button class="link" data-action="tab" data-tab="requests">' + esc(t('view_all')) + '</button></div>';
        html += '<div class="card" style="padding:6px 14px">' + requestRows(d.recent_requests, t('no_requests')) + '</div>';
        viewEl.innerHTML = html;
    }
    function tile(k, v, extra) {
        return '<div class="tile ' + (extra || '') + '"><div class="k">' + esc(k) + '</div><div class="v">' + esc(v === undefined || v === null ? 0 : v) + '</div></div>';
    }
    function requestRows(items, emptyText) {
        if (!items || !items.length) { return '<div class="empty">' + esc(emptyText || t('no_requests')) + '</div>'; }
        return items.map(function (r) {
            var sub = r.reference_no + ' · ' + fmtDate(r.submitted_at || r.created_at, false);
            if (r.job && r.job.assignee_name) { sub += ' · ' + r.job.assignee_name; }
            return '<button class="row" data-action="open-request" data-id="' + r.id + '">' +
                '<span class="r-ic">' + esc(initials(r.customer_name)) + '</span>' +
                '<span class="r-main"><span class="r-title">' + esc(r.customer_name) + '</span>' +
                '<span class="r-sub">' + esc(r.form_title || r.reference_no) + ' · ' + esc(r.reference_no) + '</span></span>' +
                '<span class="r-side">' + pill(r.status) + '<span class="r-sub">' + esc(fmtDate(r.submitted_at || r.created_at, false)) + '</span></span></button>';
        }).join('');
    }
    function renderSuperHome(d) {
        var s = d.stats || {};
        var html = '<div class="hero"><div class="h-label">' + esc(t('platform_overview')) + '</div>' +
            '<div class="h-value">' + esc(s.businesses_total || 0) + '</div>' +
            '<div class="h-sub">' + esc(t('businesses')) + ' · ' + esc(t('active')) + ' ' + esc(s.businesses_active || 0) + '</div>' +
            '<div class="h-row">' +
            '<div class="h-cell"><div class="k">' + esc(t('expired')) + '</div><div class="v">' + esc(s.businesses_expired || 0) + '</div></div>' +
            '<div class="h-cell"><div class="k">' + esc(t('suspended')) + '</div><div class="v">' + esc(s.businesses_suspended || 0) + '</div></div>' +
            '</div></div>';
        html += '<div class="grid-3" style="margin-top:12px">' +
            tile(t('requests_count'), s.requests_total, '') + tile(t('users_count'), s.users_total, '') + tile(t('stat_pending'), s.open_tickets, 'accent') + '</div>';
        html += '<div class="section-title"><h2>' + esc(t('recent_businesses')) + '</h2>' +
            '<button class="link" data-action="tab" data-tab="businesses">' + esc(t('view_all')) + '</button></div>';
        html += '<div class="card" style="padding:6px 14px">' + businessRows(d.recent_businesses, t('no_businesses')) + '</div>';
        viewEl.innerHTML = html;
    }
    function businessRows(items, emptyText) {
        if (!items || !items.length) { return '<div class="empty">' + esc(emptyText || t('no_businesses')) + '</div>'; }
        return items.map(function (b) {
            return '<button class="row" data-action="open-business" data-id="' + b.id + '">' +
                '<span class="r-ic">' + ico('building') + '</span>' +
                '<span class="r-main"><span class="r-title">' + esc(b.name) + '</span>' +
                '<span class="r-sub">' + esc(b.slug) + ' · ' + esc(t('expires')) + ' ' + esc(b.subscription_expires_at || '—') + '</span></span>' +
                '<span class="r-side">' + pill(b.status, b.status ? t(b.status) : '') + '</span></button>';
        }).join('');
    }

    /* ------------------------------ requests ------------------------------ */
    function viewRequests() {
        if (!S.requests.items.length) {
            viewEl.innerHTML = requestsShellHtml() + '<div class="card" style="padding:6px 14px" id="reqList">' + loadingHtml() + '</div>';
            bindRequestsScreen();
            loadRequests(true);
        } else {
            viewEl.innerHTML = requestsShellHtml() + '<div class="card" style="padding:6px 14px" id="reqList">' + requestsListHtml() + '</div>';
            bindRequestsScreen();
        }
    }
    function requestChips() {
        var chips = [['', t('all')], ['pending_review', ''], ['under_review', ''], ['accepted', ''], ['in_progress', ''], ['awaiting_payment', ''], ['completed', ''], ['ready_for_delivery', ''], ['delivered', ''], ['rejected', ''], ['cancelled', '']];
        return '<div class="chips">' + chips.map(function (c) {
            var label = c[1] || I18N.statusLabel(c[0]);
            return '<button type="button" class="chip ' + (S.filters.status === c[0] ? 'on' : '') + '" data-action="req-chip" data-status="' + c[0] + '">' + esc(label) + '</button>';
        }).join('') + '</div>';
    }
    function requestsShellHtml() {
        return '<div class="search-wrap">' + ico('search') +
            '<input class="input" id="reqSearch" type="search" placeholder="' + esc(t('search_requests')) + '" value="' + esc(S.filters.q) + '"></div>' +
            requestChips();
    }
    function requestsListHtml() {
        if (S.requests.loading && !S.requests.items.length) { return loadingHtml(); }
        if (!S.requests.items.length) { return '<div class="empty">' + ico('inbox') + esc(t('no_requests')) + '</div>'; }
        var html = requestRows(S.requests.items, t('no_requests'));
        if (S.requests.meta.current_page < S.requests.meta.last_page) {
            html += '<div style="padding:12px 0"><button class="btn ghost block sm" data-action="req-more">' + esc(t('load_more')) + '</button></div>';
        }
        return html;
    }
    function bindRequestsScreen() {
        var timer = null;
        var input = q('#reqSearch', viewEl);
        if (input) {
            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    S.filters.q = input.value.trim();
                    loadRequests(true);
                }, 420);
            });
        }
    }
    function loadRequests(reset) {
        if (reset) { S.requests.items = []; S.requests.page = 1; S.requests.meta = {}; }
        S.requests.loading = true;
        var listEl = q('#reqList', viewEl);
        if (listEl && reset) { listEl.innerHTML = loadingHtml(); }
        var page = S.requests.page;
        API.get('/requests', { status: S.filters.status, q: S.filters.q, page: page }).then(function (res) {
            var items = res.data || [];
            if (reset) { S.requests.items = items; } else { S.requests.items = S.requests.items.concat(items); }
            S.requests.meta = res.meta || {};
            S.requests.loading = false;
            var el = q('#reqList', viewEl);
            if (el) { el.innerHTML = requestsListHtml(); }
        }).catch(function (err) {
            S.requests.loading = false;
            var el = q('#reqList', viewEl);
            if (el) { el.innerHTML = errorHtml(errMessage(err), 'req-reload'); }
        });
    }

    /* ------------------------------ request detail ------------------------------ */
    function viewRequest() {
        viewEl.innerHTML = loadingHtml();
        API.get('/requests/' + S.params.id).then(function (res) {
            S.detail = res.data;
            renderRequestDetail();
        }).catch(function (err) { viewEl.innerHTML = errorHtml(errMessage(err)); });
    }
    function renderRequestDetail() {
        var d = S.detail;
        if (!d) { viewRequest(); return; }
        var html = '<button class="back-btn" data-action="back">' + ico('back') + '</button>';
        html += '<div class="card">' +
            '<div class="detail-head"><div><div class="ref">' + esc(d.reference_no) + '</div>' +
            '<div class="sub">' + esc(d.form_title || '') + ' · ' + esc(fmtDate(d.submitted_at || d.created_at)) + '</div></div>' +
            pill(d.status) + '</div>';

        var acts = '';
        if (d.can && d.can.process) { acts += '<button class="btn brand sm" data-action="sheet-status">' + esc(t('change_status')) + '</button>'; }
        if (d.can && d.can.assign) { acts += '<button class="btn ghost sm" data-action="sheet-assign">' + ico('users') + esc(t('assign_job')) + '</button>'; }
        if (d.can && d.can.process) { acts += '<button class="btn ghost sm" data-action="sheet-note">' + ico('note') + esc(t('add_note')) + '</button>'; }
        if (d.can && d.can.upload && d.job) { acts += '<button class="btn ghost sm" data-action="sheet-upload">' + ico('upload') + esc(t('upload_files')) + '</button>'; }
        if (acts) { html += '<div class="action-bar">' + acts + '</div>'; }
        html += '</div>';

        // customer
        html += '<div class="section-title"><h2>' + esc(t('customer')) + '</h2></div><div class="card">' +
            '<div class="kv"><span class="k">' + esc(t('customer')) + '</span><span class="v">' + esc(d.customer_name) + '</span></div>' +
            '<div class="kv"><span class="k">' + esc(t('phone')) + '</span><span class="v"><a href="tel:' + esc(d.customer_phone) + '">' + esc(d.customer_phone) + '</a></span></div>' +
            (d.customer_email ? '<div class="kv"><span class="k">' + esc(t('email')) + '</span><span class="v"><a href="mailto:' + esc(d.customer_email) + '">' + esc(d.customer_email) + '</a></span></div>' : '') +
            (d.customer && d.customer.address ? '<div class="kv"><span class="k">' + esc(t('profile')) + '</span><span class="v">' + esc(d.customer.address) + '</span></div>' : '') +
            '</div>';

        // job
        if (d.job) {
            html += '<div class="section-title"><h2>' + esc(t('job')) + '</h2></div><div class="card">' +
                '<div class="kv"><span class="k">' + esc(t('status')) + '</span><span class="v">' + pill(d.job.status) + '</span></div>' +
                '<div class="kv"><span class="k">' + esc(t('assignee')) + '</span><span class="v">' + esc(d.job.assignee_name || t('unassigned')) + '</span></div>' +
                '<div class="kv"><span class="k">' + esc(t('priority')) + '</span><span class="v">' + esc(I18N.priorityLabel(d.job.priority, d.job.priority)) + '</span></div>' +
                (d.job.due_date ? '<div class="kv"><span class="k">' + esc(t('due_date')) + '</span><span class="v">' + esc(d.job.due_date) + '</span></div>' : '') +
                (d.job.price !== null && d.job.price !== undefined ? '<div class="kv"><span class="k">' + esc(t('price')) + '</span><span class="v">' + esc(money(d.job.price)) + '</span></div>' : '') +
                '<div class="kv"><span class="k">' + esc(t('payment_status')) + '</span><span class="v">' + pill(d.job.payment_status, d.job.payment_status) + '</span></div>' +
                '</div>';
        }

        // answers
        if (d.answers && d.answers.length) {
            html += '<div class="section-title"><h2>' + esc(t('answers')) + '</h2></div><div class="card">' +
                d.answers.map(function (a) {
                    return '<div class="kv"><span class="k">' + esc(a.label) + '</span><span class="v">' + esc(a.value === null || a.value === undefined || a.value === '' ? '—' : String(a.value).replace(/<[^>]*>/g, ' ').slice(0, 600)) + '</span></div>';
                }).join('') + '</div>';
        }

        // attachments
        html += '<div class="section-title"><h2>' + esc(t('attachments')) + '</h2></div><div class="card" style="padding:6px 14px">';
        if (!d.attachments || !d.attachments.length) {
            html += '<div class="empty">' + esc(t('no_attachments')) + '</div>';
        } else {
            html += d.attachments.map(function (a) {
                return '<button class="row" data-action="download" data-id="' + a.id + '">' +
                    '<span class="r-ic">' + ico('file') + '</span>' +
                    '<span class="r-main"><span class="r-title">' + esc(a.name) + '</span>' +
                    '<span class="r-sub">' + esc(a.type) + ' · ' + esc(sizeKb(a.size)) + ' · ' + esc(fmtDate(a.created_at, false)) + '</span></span>' +
                    '<span class="r-side">' + ico('download') + '</span></button>';
            }).join('');
        }
        html += '</div>';

        // payments
        if (d.payments && d.payments.length) {
            html += '<div class="section-title"><h2>' + esc(t('payments')) + '</h2></div><div class="card">' +
                d.payments.map(function (pmt) {
                    return '<div class="kv"><span class="k">' + esc(pmt.payment_date || '') + ' · ' + esc(I18N.methodLabel(pmt.method, pmt.method)) + '</span>' +
                        '<span class="v">' + esc(money(pmt.amount_paid)) + ' ' + pill(pmt.status, pmt.status) + '</span></div>';
                }).join('') + '</div>';
        }

        // history
        html += '<div class="section-title"><h2>' + esc(t('timeline')) + '</h2></div><div class="card">';
        if (!d.history || !d.history.length) {
            html += '<div class="empty">' + esc(t('history')) + ' —</div>';
        } else {
            html += '<ul class="timeline">' + d.history.map(function (h) {
                return '<li><div class="t-title">' + esc(I18N.statusLabel(h.to, h.to_label)) + '</div>' +
                    (h.note ? '<div>' + esc(h.note) + '</div>' : '') +
                    '<div class="t-meta">' + esc(fmtDate(h.at)) + (h.changed_by ? ' · ' + esc(h.changed_by) : '') + '</div></li>';
            }).join('') + '</ul>';
        }
        html += '</div>';

        // notes
        html += '<div class="section-title"><h2>' + esc(t('internal_notes')) + '</h2></div><div class="card">';
        if (!d.notes || !d.notes.length) {
            html += '<div class="empty">' + esc(t('no_notes')) + '</div>';
        } else {
            html += d.notes.map(function (n) {
                return '<div class="note-item">' + esc(n.note) + '<div class="n-meta">' + esc(n.user || '') + ' · ' + esc(fmtDate(n.at)) + '</div></div>';
            }).join('');
        }
        html += '</div>';

        viewEl.innerHTML = html;
    }
    function downloadAttachment(id) {
        var d = S.detail;
        var att = (d.attachments || []).filter(function (a) { return String(a.id) === String(id); })[0];
        if (!att) { return; }
        var url = API.state.base.replace(/\/$/, '') + att.download_path;
        if (window.AndroidBridge && AndroidBridge.download) {
            AndroidBridge.download(url, API.state.token, att.name);
            toast(t('download') + ': ' + att.name);
            return;
        }
        // browser fallback: authenticated fetch → blob link
        fetch(url, { headers: { Authorization: 'Bearer ' + API.state.token, Accept: '*/*' } }).then(function (res) {
            if (!res.ok) { throw new Error('HTTP ' + res.status); }
            return res.blob();
        }).then(function (blob) {
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = att.name;
            document.body.appendChild(a);
            a.click();
            setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
        }).catch(function (err) { toast(errMessage(err), 'bad'); });
    }

    /* ------------------------------ sheets (modal forms) ------------------------------ */
    function openSheet(html) {
        sheetRoot.innerHTML = '<div class="sheet-backdrop" data-close="1"><div class="sheet" id="sheetCard" role="dialog">' +
            '<div class="grabber"></div>' + html + '</div></div>';
    }
    function closeSheet() { sheetRoot.innerHTML = ''; }
    function sheetError(msg) {
        var el = q('#sheetError', sheetRoot);
        if (el) { el.textContent = msg; el.hidden = false; }
        else { toast(msg, 'bad'); }
    }
    function ensureLookups() {
        if (S.lookups) { return Promise.resolve(S.lookups); }
        return API.get('/lookups').then(function (res) { S.lookups = res.data; return S.lookups; });
    }
    function statusOptions(current) {
        var list = (S.meta && S.meta.statuses) || [];
        return list.map(function (s) {
            return '<button type="button" class="opt ' + (s.value === current ? 'on' : '') + '" data-pick="status" data-value="' + esc(s.value) + '">' +
                '<span class="dot"></span><span>' + esc(I18N.statusLabel(s.value, s.label)) + '</span></button>';
        }).join('');
    }
    function methodOptions(current) {
        var list = (S.meta && S.meta.payment_methods) || [];
        return list.map(function (m) {
            return '<button type="button" class="opt ' + (m.value === current ? 'on' : '') + '" data-pick="method" data-value="' + esc(m.value) + '">' +
                '<span class="dot"></span><span>' + esc(I18N.methodLabel(m.value, m.label)) + '</span></button>';
        }).join('');
    }
    function bindPicker(name) {
        qa('[data-pick="' + name + '"]', sheetRoot).forEach(function (btn) {
            btn.addEventListener('click', function () {
                qa('[data-pick="' + name + '"]', sheetRoot).forEach(function (b) { b.classList.remove('on'); });
                btn.classList.add('on');
            });
        });
    }
    function picked(name, fallback) {
        var on = q('[data-pick="' + name + '"].on', sheetRoot);
        return on ? on.getAttribute('data-value') : (fallback || '');
    }

    function sheetStatus() {
        var d = S.detail;
        openSheet('<h3>' + esc(t('change_status')) + '</h3>' +
            '<div id="sheetError" class="form-error" hidden></div>' +
            '<div class="opt-list">' + statusOptions(d.status) + '</div>' +
            '<label class="field"><span class="lbl">' + esc(t('note_optional')) + '</span><textarea class="textarea" id="shStatusNote"></textarea></label>' +
            '<div class="sheet-actions"><button class="btn ghost" data-action="close-sheet">' + esc(t('cancel')) + '</button>' +
            '<button class="btn brand" id="shStatusSave">' + esc(t('save')) + '</button></div>');
        bindPicker('status');
        q('#shStatusSave', sheetRoot).addEventListener('click', function () {
            var status = picked('status', d.status);
            var note = q('#shStatusNote', sheetRoot).value.trim();
            var btn = q('#shStatusSave', sheetRoot); btn.disabled = true; btn.textContent = t('saving');
            API.post('/requests/' + d.id + '/status', { status: status, note: note || null }).then(function (res) {
                closeSheet();
                S.detail = res.data;
                toast(res.message || t('saved'), 'ok');
                if (S.view === 'request') { renderRequestDetail(); } else { refresh(); }
            }).catch(function (err) { btn.disabled = false; btn.textContent = t('save'); sheetError(errMessage(err)); });
        });
    }
    function sheetAssign() {
        var d = S.detail;
        openSheet('<h3>' + esc(t('assign_job')) + '</h3><div id="sheetError" class="form-error" hidden></div><div id="assignBody">' + loadingHtml() + '</div>');
        ensureLookups().then(function (lk) {
            var cur = d.job ? d.job.assigned_to : null;
            var opts = (lk.staff || []).map(function (s) {
                return '<button type="button" class="opt ' + (String(s.id) === String(cur) ? 'on' : '') + '" data-pick="staff" data-value="' + s.id + '">' +
                    '<span class="dot"></span><span>' + esc(s.name) + '<div class="o-sub">' + esc(roleLabel(s.role)) + '</div></span></button>';
            }).join('') || '<div class="empty">' + esc(t('no_results')) + '</div>';
            q('#assignBody', sheetRoot).innerHTML =
                '<div class="opt-list">' + opts + '</div>' +
                '<label class="field"><span class="lbl">' + esc(t('note_optional')) + '</span><input class="input" id="shAssignNote"></label>' +
                '<div class="sheet-actions"><button class="btn ghost" data-action="close-sheet">' + esc(t('cancel')) + '</button>' +
                '<button class="btn brand" id="shAssignSave">' + esc(t('save')) + '</button></div>';
            bindPicker('staff');
            q('#shAssignSave', sheetRoot).addEventListener('click', function () {
                var staffId = picked('staff', null);
                if (!staffId) { sheetError(t('select_staff')); return; }
                var btn = q('#shAssignSave', sheetRoot); btn.disabled = true; btn.textContent = t('saving');
                API.post('/requests/' + d.id + '/assign', { assigned_to: Number(staffId), note: q('#shAssignNote', sheetRoot).value.trim() || null }).then(function (res) {
                    closeSheet();
                    S.detail = res.data;
                    toast(res.message || t('saved'), 'ok');
                    renderRequestDetail();
                }).catch(function (err) { btn.disabled = false; btn.textContent = t('save'); sheetError(errMessage(err)); });
            });
        }).catch(function (err) { q('#assignBody', sheetRoot).innerHTML = errorHtml(errMessage(err), 'close-sheet'); });
    }
    function sheetNote() {
        var d = S.detail;
        openSheet('<h3>' + esc(t('add_note')) + '</h3><div id="sheetError" class="form-error" hidden></div>' +
            '<label class="field"><span class="lbl">' + esc(t('note')) + '</span><textarea class="textarea" id="shNoteText" placeholder="' + esc(t('note_ph')) + '"></textarea></label>' +
            '<div class="sheet-actions"><button class="btn ghost" data-action="close-sheet">' + esc(t('cancel')) + '</button>' +
            '<button class="btn brand" id="shNoteSave">' + esc(t('save')) + '</button></div>');
        q('#shNoteSave', sheetRoot).addEventListener('click', function () {
            var note = q('#shNoteText', sheetRoot).value.trim();
            if (!note) { sheetError(t('note_ph')); return; }
            var btn = q('#shNoteSave', sheetRoot); btn.disabled = true; btn.textContent = t('saving');
            API.post('/requests/' + d.id + '/notes', { note: note }).then(function (res) {
                closeSheet();
                S.detail = res.data;
                toast(res.message || t('saved'), 'ok');
                renderRequestDetail();
            }).catch(function (err) { btn.disabled = false; btn.textContent = t('save'); sheetError(errMessage(err)); });
        });
    }
    function sheetUpload() {
        var d = S.detail;
        if (!d.job) { return; }
        openSheet('<h3>' + esc(t('upload_files')) + '</h3><div id="sheetError" class="form-error" hidden></div>' +
            '<label class="field"><span class="lbl">' + esc(t('files_to_upload')) + '</span>' +
            '<input class="input" style="padding:10px" type="file" id="shUploadFiles" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"></label>' +
            '<label class="field"><span class="lbl">' + esc(t('note_optional')) + '</span><input class="input" id="shUploadNote"></label>' +
            '<div class="sheet-actions"><button class="btn ghost" data-action="close-sheet">' + esc(t('cancel')) + '</button>' +
            '<button class="btn brand" id="shUploadSave">' + esc(t('upload')) + '</button></div>');
        q('#shUploadSave', sheetRoot).addEventListener('click', function () {
            var files = q('#shUploadFiles', sheetRoot).files;
            if (!files || !files.length) { sheetError(t('files_to_upload')); return; }
            var fd = new FormData();
            for (var i = 0; i < files.length; i++) { fd.append('files[]', files[i]); }
            var note = q('#shUploadNote', sheetRoot).value.trim();
            if (note) { fd.append('note', note); }
            var btn = q('#shUploadSave', sheetRoot); btn.disabled = true; btn.textContent = t('saving');
            API.upload('/jobs/' + d.job.id + '/upload', fd).then(function (res) {
                closeSheet();
                S.detail = res.data;
                toast(res.message || t('saved'), 'ok');
                renderRequestDetail();
            }).catch(function (err) { btn.disabled = false; btn.textContent = t('upload'); sheetError(errMessage(err)); });
        });
    }
    function sheetIncome() {
        openSheet('<h3>' + esc(t('income_title')) + '</h3><div id="sheetError" class="form-error" hidden></div><div id="incomeBody">' + loadingHtml() + '</div>');
        ensureLookups().then(function (lk) {
            q('#incomeBody', sheetRoot).innerHTML =
                '<label class="field"><span class="lbl">' + esc(t('amount')) + '</span>' +
                '<input class="input amount-input" id="incAmount" type="number" inputmode="decimal" step="0.01" min="0" placeholder="0"></label>' +
                '<label class="field"><span class="lbl">' + esc(t('service')) + '</span><select class="select" id="incService">' +
                (lk.services || []).map(function (s) { return '<option value="' + s.id + '">' + esc(s.name) + '</option>'; }).join('') + '</select></label>' +
                '<div class="field"><span class="lbl">' + esc(t('method')) + '</span><div class="opt-list" style="gap:6px">' + methodOptions('cash') + '</div></div>' +
                '<div class="grid-2"><label class="field"><span class="lbl">' + esc(t('date')) + '</span><input class="input" id="incDate" type="date" value="' + todayStr() + '"></label>' +
                '<label class="field"><span class="lbl">' + esc(t('time')) + '</span><input class="input" id="incTime" type="time" value="' + nowTimeStr() + '"></label></div>' +
                '<label class="field"><span class="lbl">' + esc(t('reference')) + ' (' + esc(t('optional')) + ')</span><input class="input" id="incRef"></label>' +
                '<label class="field"><span class="lbl">' + esc(t('description')) + ' (' + esc(t('optional')) + ')</span><input class="input" id="incDesc"></label>' +
                '<div class="sheet-actions"><button class="btn ghost" data-action="close-sheet">' + esc(t('cancel')) + '</button>' +
                '<button class="btn brand" id="incSave">' + esc(t('add_income')) + '</button></div>';
            bindPicker('method');
            q('#incSave', sheetRoot).addEventListener('click', function () {
                var amount = parseFloat(q('#incAmount', sheetRoot).value);
                var serviceId = q('#incService', sheetRoot).value;
                if (!serviceId) { sheetError(t('service')); return; }
                if (!(amount > 0)) { sheetError(t('amount')); return; }
                var btn = q('#incSave', sheetRoot); btn.disabled = true; btn.textContent = t('saving');
                API.post('/finance/income', {
                    service_id: Number(serviceId),
                    amount: amount,
                    payment_method: picked('method', 'cash'),
                    transaction_at: q('#incDate', sheetRoot).value + 'T' + (q('#incTime', sheetRoot).value || nowTimeStr()),
                    reference: q('#incRef', sheetRoot).value.trim() || null,
                    description: q('#incDesc', sheetRoot).value.trim() || null
                }).then(function (res) {
                    closeSheet();
                    toast(res.message || t('saved'), 'ok');
                    afterFinanceChange();
                }).catch(function (err) { btn.disabled = false; btn.textContent = t('add_income'); sheetError(errMessage(err)); });
            });
        }).catch(function (err) { q('#incomeBody', sheetRoot).innerHTML = errorHtml(errMessage(err), 'close-sheet'); });
    }
    function sheetExpense() {
        openSheet('<h3>' + esc(t('expense_title')) + '</h3><div id="sheetError" class="form-error" hidden></div><div id="expenseBody">' + loadingHtml() + '</div>');
        ensureLookups().then(function (lk) {
            q('#expenseBody', sheetRoot).innerHTML =
                '<label class="field"><span class="lbl">' + esc(t('amount')) + '</span>' +
                '<input class="input amount-input" id="expAmount" type="number" inputmode="decimal" step="0.01" min="0" placeholder="0"></label>' +
                '<label class="field"><span class="lbl">' + esc(t('title')) + '</span><input class="input" id="expTitle" placeholder="' + esc(t('title')) + '"></label>' +
                '<label class="field"><span class="lbl">' + esc(t('category')) + ' (' + esc(t('optional')) + ')</span><select class="select" id="expCategory"><option value="">' + esc(t('select_optional')) + '</option>' +
                (lk.expense_categories || []).map(function (c) { return '<option value="' + c.id + '">' + esc(c.name) + '</option>'; }).join('') + '</select></label>' +
                '<div class="field"><span class="lbl">' + esc(t('method')) + '</span><div class="opt-list" style="gap:6px">' + methodOptions('cash') + '</div></div>' +
                '<div class="grid-2"><label class="field"><span class="lbl">' + esc(t('date')) + '</span><input class="input" id="expDate" type="date" value="' + todayStr() + '"></label>' +
                '<label class="field"><span class="lbl">' + esc(t('time')) + '</span><input class="input" id="expTime" type="time" value="' + nowTimeStr() + '"></label></div>' +
                '<label class="field"><span class="lbl">' + esc(t('supplier')) + ' (' + esc(t('optional')) + ')</span><input class="input" id="expSupplier"></label>' +
                '<label class="field"><span class="lbl">' + esc(t('description')) + ' (' + esc(t('optional')) + ')</span><input class="input" id="expDesc"></label>' +
                '<div class="sheet-actions"><button class="btn ghost" data-action="close-sheet">' + esc(t('cancel')) + '</button>' +
                '<button class="btn brand" id="expSave">' + esc(t('add_expense_btn')) + '</button></div>';
            bindPicker('method');
            q('#expSave', sheetRoot).addEventListener('click', function () {
                var amount = parseFloat(q('#expAmount', sheetRoot).value);
                var title = q('#expTitle', sheetRoot).value.trim();
                if (!title) { sheetError(t('title')); return; }
                if (!(amount > 0)) { sheetError(t('amount')); return; }
                var btn = q('#expSave', sheetRoot); btn.disabled = true; btn.textContent = t('saving');
                API.post('/finance/expenses', {
                    title: title,
                    expense_category_id: q('#expCategory', sheetRoot).value ? Number(q('#expCategory', sheetRoot).value) : null,
                    amount: amount,
                    payment_method: picked('method', 'cash'),
                    expense_date: q('#expDate', sheetRoot).value,
                    expense_time: q('#expTime', sheetRoot).value || null,
                    supplier: q('#expSupplier', sheetRoot).value.trim() || null,
                    description: q('#expDesc', sheetRoot).value.trim() || null
                }).then(function (res) {
                    closeSheet();
                    toast(res.message || t('saved'), 'ok');
                    afterFinanceChange();
                }).catch(function (err) { btn.disabled = false; btn.textContent = t('add_expense_btn'); sheetError(errMessage(err)); });
            });
        }).catch(function (err) { q('#expenseBody', sheetRoot).innerHTML = errorHtml(errMessage(err), 'close-sheet'); });
    }
    function afterFinanceChange() {
        if (S.view === 'finance') { viewFinance(); }
        else if (S.view === 'home') { viewHome(); }
        else { refresh(); }
    }
    function sheetForgotPassword() {
        // Step 1: request a 6-digit OTP by registered email.
        openSheet('<h3>' + esc(t('forgot_title')) + '</h3><div id="sheetError" class="form-error" hidden></div>' +
            '<label class="field"><span class="lbl">' + esc(t('forgot_email')) + '</span><input class="input" id="fpEmail" type="email" autocapitalize="none" autocorrect="off"></label>' +
            '<div class="form-note" style="margin-bottom:10px">' + esc(t('password_rule')) + '</div>' +
            '<div class="sheet-actions"><button class="btn ghost" data-action="close-sheet">' + esc(t('cancel')) + '</button>' +
            '<button class="btn brand" id="fpSend">' + esc(t('send_code')) + '</button></div>');
        q('#fpSend', sheetRoot).addEventListener('click', function () {
            var email = q('#fpEmail', sheetRoot).value.trim();
            if (!email) { sheetError(t('forgot_email')); return; }
            var btn = q('#fpSend', sheetRoot); btn.disabled = true; btn.textContent = t('sending');
            API.post('/auth/forgot-password', { email: email }).then(function (res) {
                forgotOtpStep(email);
                toast(res.message || t('send_code'), 'ok');
            }).catch(function (err) { btn.disabled = false; btn.textContent = t('send_code'); sheetError(errMessage(err)); });
        });
    }
    function forgotOtpStep(email) {
        // Step 2: verify the OTP, then set the new password on the same screen.
        openSheet('<h3>' + esc(t('forgot_title')) + '</h3><div id="sheetError" class="form-error" hidden></div>' +
            '<label class="field"><span class="lbl">' + esc(t('forgot_email')) + '</span><input class="input" id="fpEmail2" type="email" value="' + esc(email) + '" autocapitalize="none" autocorrect="off"></label>' +
            '<label class="field"><span class="lbl">' + esc(t('otp_label')) + '</span><input class="input" id="fpOtp" inputmode="numeric" maxlength="6" autocomplete="one-time-code"></label>' +
            '<label class="field"><span class="lbl">' + esc(t('new_password')) + '</span><input class="input" id="fpPw" type="password"></label>' +
            '<label class="field"><span class="lbl">' + esc(t('new_password_confirm')) + '</span><input class="input" id="fpPw2" type="password"></label>' +
            '<div class="form-note" style="margin-bottom:10px">' + esc(t('password_rule')) + '</div>' +
            '<div class="sheet-actions"><button class="btn ghost" id="fpResend">' + esc(t('resend_code')) + '</button>' +
            '<button class="btn brand" id="fpReset">' + esc(t('reset_password')) + '</button></div>');
        q('#fpResend', sheetRoot).addEventListener('click', function () {
            API.post('/auth/forgot-password', { email: q('#fpEmail2', sheetRoot).value.trim() })
                .then(function (res) { toast(res.message || t('send_code'), 'ok'); })
                .catch(function (err) { sheetError(errMessage(err)); });
        });
        q('#fpReset', sheetRoot).addEventListener('click', function () {
            var btn = q('#fpReset', sheetRoot); btn.disabled = true; btn.textContent = t('saving');
            var email2 = q('#fpEmail2', sheetRoot).value.trim();
            var otp = q('#fpOtp', sheetRoot).value.trim();
            var pw = q('#fpPw', sheetRoot).value;
            API.post('/auth/verify-otp', { email: email2, otp: otp }).then(function (res) {
                return API.post('/auth/reset-password', {
                    email: email2, token: res.reset_token, password: pw,
                    password_confirmation: q('#fpPw2', sheetRoot).value
                });
            }).then(function (res) {
                closeSheet();
                toast(res.message || t('reset_done'), 'ok');
                if (q('#loginId', viewEl)) { q('#loginId', viewEl).value = email2; }
            }).catch(function (err) {
                btn.disabled = false; btn.textContent = t('reset_password');
                sheetError(errMessage(err));
            });
        });
    }
    function sheetPassword() {
        openSheet('<h3>' + esc(t('change_password')) + '</h3><div id="sheetError" class="form-error" hidden></div>' +
            '<label class="field"><span class="lbl">' + esc(t('current_password')) + '</span><input class="input" id="pwCur" type="password"></label>' +
            '<label class="field"><span class="lbl">' + esc(t('new_password')) + '</span><input class="input" id="pwNew" type="password"></label>' +
            '<label class="field"><span class="lbl">' + esc(t('confirm_password')) + '</span><input class="input" id="pwConf" type="password"></label>' +
            '<div class="sheet-actions"><button class="btn ghost" data-action="close-sheet">' + esc(t('cancel')) + '</button>' +
            '<button class="btn brand" id="pwSave">' + esc(t('save')) + '</button></div>');
        q('#pwSave', sheetRoot).addEventListener('click', function () {
            var btn = q('#pwSave', sheetRoot); btn.disabled = true; btn.textContent = t('saving');
            API.put('/me/password', {
                current_password: q('#pwCur', sheetRoot).value,
                password: q('#pwNew', sheetRoot).value,
                password_confirmation: q('#pwConf', sheetRoot).value
            }).then(function (res) {
                closeSheet();
                if (res.data) { applyUser(res.data); }
                toast(res.message || t('saved'), 'ok');
            }).catch(function (err) { btn.disabled = false; btn.textContent = t('save'); sheetError(errMessage(err)); });
        });
    }
    function sheetServer() {
        openSheet('<h3>' + esc(t('server')) + '</h3>' +
            '<label class="field"><span class="lbl">' + esc(t('api_base')) + '</span><input class="input" id="serverUrl" type="url" autocapitalize="none" autocorrect="off" value="' + esc(API.state.base) + '"></label>' +
            '<div class="form-note" style="margin-bottom:12px">' + esc(t('server_hint')) + '</div>' +
            '<div class="sheet-actions"><button class="btn ghost" data-action="close-sheet">' + esc(t('cancel')) + '</button>' +
            '<button class="btn brand" id="serverSave">' + esc(t('save_server')) + '</button></div>');
        q('#serverSave', sheetRoot).addEventListener('click', function () {
            API.setBase(q('#serverUrl', sheetRoot).value);
            closeSheet();
            toast(t('saved'), 'ok');
            viewHome();
        });
    }
    function sheetNotification(id) {
        var n = (S.notifications.items || []).filter(function (x) { return String(x.id) === String(id); })[0];
        if (!n) { return; }
        openSheet('<h3>' + esc(n.title) + '</h3>' +
            '<div style="font-size:14px;line-height:1.55;margin-bottom:6px">' + esc(n.message) + '</div>' +
            '<div class="form-note">' + esc(fmtDate(n.created_at)) + '</div>' +
            (n.action_url ? '<div style="margin-top:12px"><button class="btn ghost sm" id="notifOpenWeb">' + esc(t('download')) + ' · Web</button></div>' : '') +
            '<div class="sheet-actions"><button class="btn brand" data-action="close-sheet">' + esc(t('cancel')) + '</button></div>');
        var web = q('#notifOpenWeb', sheetRoot);
        if (web) { web.addEventListener('click', function () { if (window.AndroidBridge && AndroidBridge.openUrl) { AndroidBridge.openUrl(n.action_url); } else { window.open(n.action_url, '_blank'); } }); }
        if (!n.read) { markNotificationRead(n); }
    }
    function sheetSuspend(biz) {
        openSheet('<h3>' + esc(t('suspend')) + ' · ' + esc(biz.name) + '</h3><div id="sheetError" class="form-error" hidden></div>' +
            '<div class="form-note" style="margin-bottom:10px">' + esc(t('confirm_suspend')) + '</div>' +
            '<label class="field"><span class="lbl">' + esc(t('suspend_reason')) + '</span><input class="input" id="suspNote"></label>' +
            '<div class="sheet-actions"><button class="btn ghost" data-action="close-sheet">' + esc(t('cancel')) + '</button>' +
            '<button class="btn danger" id="suspSave">' + esc(t('suspend')) + '</button></div>');
        q('#suspSave', sheetRoot).addEventListener('click', function () {
            var btn = q('#suspSave', sheetRoot); btn.disabled = true;
            API.post('/super-admin/businesses/' + biz.id + '/suspend', { note: q('#suspNote', sheetRoot).value.trim() || null }).then(function (res) {
                closeSheet(); toast(res.message || t('saved'), 'ok'); viewBusiness();
            }).catch(function (err) { btn.disabled = false; sheetError(errMessage(err)); });
        });
    }

    /* ------------------------------ finance ------------------------------ */
    function viewFinance() {
        viewEl.innerHTML = loadingHtml();
        Promise.all([
            API.get('/finance/summary'),
            S.income.items.length ? Promise.resolve({ data: S.income.items, meta: S.income.meta }) : API.get('/finance/income', { page: 1 }),
            S.expenses.items.length ? Promise.resolve({ data: S.expenses.items, meta: S.expenses.meta }) : API.get('/finance/expenses', { page: 1 })
        ]).then(function (all) {
            S.finance = all[0].data;
            if (all[0].data.currency) { S.currency = all[0].data.currency; }
            if (!S.income.items.length) { S.income.items = all[1].data || []; S.income.meta = all[1].meta || {}; S.income.page = 1; }
            if (!S.expenses.items.length) { S.expenses.items = all[2].data || []; S.expenses.meta = all[2].meta || {}; S.expenses.page = 1; }
            renderFinance();
        }).catch(function (err) { viewEl.innerHTML = errorHtml(errMessage(err)); });
    }
    function renderFinance() {
        var f = S.finance;
        if (!f) { viewFinance(); return; }
        var u = S.user;
        var html = '<div class="section-title" style="margin-top:6px"><h2>' + esc(t('finance_summary')) + '</h2></div>';
        html += '<div class="seg" style="margin-bottom:10px">' + ['today', 'week', 'month'].map(function (r) {
            return '<button type="button" data-action="fin-range" data-range="' + r + '" class="' + (S.financeRange === r ? 'on' : '') + '">' + esc(t(r)) + '</button>';
        }).join('') + '</div>';
        var rg = f.ranges[S.financeRange];
        html += '<div class="grid-2">' +
            '<div class="tile"><div class="k">' + esc(t('income')) + '</div><div class="v" style="color:var(--ok)">' + esc(money(rg.income)) + '</div></div>' +
            '<div class="tile"><div class="k">' + esc(t('expenses')) + '</div><div class="v" style="color:var(--warn)">' + esc(money(rg.expenses)) + '</div></div>' +
            '<div class="tile accent"><div class="k">' + esc(t('profit')) + '</div><div class="v">' + esc(money(rg.profit)) + '</div></div>' +
            '<div class="tile"><div class="k">' + esc(t('stock_purchases')) + '</div><div class="v">' + esc(money(rg.stock_purchases)) + '</div></div></div>';

        var cb = f.cashbook;
        html += '<div class="section-title"><h2>' + esc(t('cashbook')) + ' · ' + esc(cb.date) + '</h2></div>' +
            '<div class="card">' +
            kv(t('opening'), money(cb.opening)) +
            kv(t('income'), money(cb.income)) +
            kv(t('expenses'), money(cb.expenses)) +
            kv(t('stock_paid'), money(cb.stock_paid)) +
            kv(t('net_movement'), money(cb.net)) +
            kv(t('closing_cash'), money(cb.closing)) +
            kv(t('outstanding'), money(f.outstanding)) +
            '</div>';

        var quick = '';
        if (u.modules && u.modules.income_record) { quick += '<button class="quick" data-action="quick-income"><span class="q-ic in">' + ico('in') + '</span>' + esc(t('record_income')) + '</button>'; }
        if (u.modules && u.modules.expense_manage) { quick += '<button class="quick" data-action="quick-expense"><span class="q-ic out">' + ico('out') + '</span>' + esc(t('add_expense')) + '</button>'; }
        if (quick) { html += '<div class="quick-grid" style="margin-top:12px">' + quick + '</div>'; }

        html += '<div class="seg" style="margin:16px 0 10px">' +
            '<button type="button" data-action="fin-tab" data-tab="income" class="' + (S.financeTab === 'income' ? 'on' : '') + '">' + esc(t('income_ledger')) + '</button>' +
            '<button type="button" data-action="fin-tab" data-tab="expense" class="' + (S.financeTab === 'expense' ? 'on' : '') + '">' + esc(t('expense_ledger')) + '</button></div>';
        html += '<div class="card" style="padding:6px 14px" id="finList">' + financeListHtml() + '</div>';
        viewEl.innerHTML = html;
    }
    function kv(k, v) { return '<div class="kv"><span class="k">' + esc(k) + '</span><span class="v">' + esc(v) + '</span></div>'; }
    function financeListHtml() {
        if (S.financeTab === 'income') {
            var inc = S.income.items || [];
            if (!inc.length) { return '<div class="empty">' + ico('wallet') + esc(t('no_transactions')) + '</div>'; }
            var h = inc.map(function (x) {
                return '<div class="row" style="cursor:default">' +
                    '<span class="r-ic" style="background:var(--ok-bg);color:var(--ok)">' + ico('in') + '</span>' +
                    '<span class="r-main"><span class="r-title">' + esc(x.service_name) + '</span>' +
                    '<span class="r-sub">' + esc(fmtDate(x.transaction_at)) + ' · ' + esc(I18N.methodLabel(x.payment_method, x.payment_method_label)) + (x.status === 'reversed' ? ' · reversed' : '') + '</span></span>' +
                    '<span class="r-side"><span class="r-amount" style="color:var(--ok)">+' + esc(money(x.amount)) + '</span>' + (x.recorded_by ? '<span class="r-sub">' + esc(x.recorded_by) + '</span>' : '') + '</span></div>';
            }).join('');
            if ((S.income.meta.current_page || 1) < (S.income.meta.last_page || 1)) {
                h += '<div style="padding:12px 0"><button class="btn ghost block sm" data-action="fin-more" data-tab="income">' + esc(t('load_more')) + '</button></div>';
            }
            return h;
        }
        var exp = S.expenses.items || [];
        if (!exp.length) { return '<div class="empty">' + ico('wallet') + esc(t('no_expenses')) + '</div>'; }
        var e = exp.map(function (x) {
            return '<div class="row" style="cursor:default">' +
                '<span class="r-ic" style="background:var(--warn-bg);color:var(--warn)">' + ico('out') + '</span>' +
                '<span class="r-main"><span class="r-title">' + esc(x.title) + '</span>' +
                '<span class="r-sub">' + esc(fmtDate(x.expense_date, false)) + ' · ' + esc(x.category_name || I18N.methodLabel(x.payment_method, x.payment_method_label)) + (x.status === 'reversed' ? ' · reversed' : '') + '</span></span>' +
                '<span class="r-side"><span class="r-amount" style="color:var(--warn)">-' + esc(money(x.amount)) + '</span>' + (x.recorded_by ? '<span class="r-sub">' + esc(x.recorded_by) + '</span>' : '') + '</span></div>';
        }).join('');
        if ((S.expenses.meta.current_page || 1) < (S.expenses.meta.last_page || 1)) {
            e += '<div style="padding:12px 0"><button class="btn ghost block sm" data-action="fin-more" data-tab="expense">' + esc(t('load_more')) + '</button></div>';
        }
        return e;
    }
    function loadMoreFinance(tab) {
        var store = tab === 'income' ? S.income : S.expenses;
        var path = tab === 'income' ? '/finance/income' : '/finance/expenses';
        API.get(path, { page: (store.page || 1) + 1 }).then(function (res) {
            store.items = store.items.concat(res.data || []);
            store.meta = res.meta || {};
            store.page = (store.page || 1) + 1;
            var el = q('#finList', viewEl);
            if (el) { el.innerHTML = financeListHtml(); }
        }).catch(function (err) { toast(errMessage(err), 'bad'); });
    }

    /* ------------------------------ notifications ------------------------------ */
    function viewNotifications() {
        viewEl.innerHTML = loadingHtml();
        S.notifications.page = 1;
        API.get('/notifications', { page: 1 }).then(function (res) {
            S.notifications.items = res.data || [];
            S.notifications.meta = res.meta || {};
            S.unread = res.meta && typeof res.meta.unread === 'number' ? res.meta.unread : S.unread;
            renderNotifications();
        }).catch(function (err) { viewEl.innerHTML = errorHtml(errMessage(err)); });
    }
    function renderNotifications() {
        var items = S.notifications.items || [];
        var html = '<div class="section-title" style="margin-top:6px"><h2>' + esc(t('notifications')) + '</h2>' +
            (S.notifications.meta && S.notifications.meta.unread ? '<button class="link" data-action="notif-read-all">' + esc(t('mark_all_read')) + '</button>' : '') + '</div>';
        if (!items.length) {
            html += '<div class="card"><div class="empty">' + ico('bell') + esc(t('no_notifications')) + '</div></div>';
        } else {
            html += '<div class="card" style="padding:6px 14px">' + items.map(function (n) {
                return '<button class="row" data-action="open-notif" data-id="' + n.id + '">' +
                    '<span class="r-ic" style="' + (n.read ? '' : 'background:var(--brand-soft);color:var(--brand)') + '">' + ico('bell') + '</span>' +
                    '<span class="r-main"><span class="r-title" style="' + (n.read ? '' : 'font-weight:800') + '">' + esc(n.title) + '</span>' +
                    '<span class="r-sub" style="white-space:normal;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical">' + esc(n.message) + '</span></span>' +
                    '<span class="r-side">' + (n.read ? '' : '<span class="pill brand">' + esc(t('nav_alerts')) + '</span>') +
                    '<span class="r-sub">' + esc(fmtDate(n.created_at, false)) + '</span></span></button>';
            }).join('') + '</div>';
            if ((S.notifications.meta.current_page || 1) < (S.notifications.meta.last_page || 1)) {
                html += '<div style="padding:12px 0"><button class="btn ghost block sm" data-action="notif-more">' + esc(t('load_more')) + '</button></div>';
            }
        }
        viewEl.innerHTML = html;
    }
    function markNotificationRead(n) {
        if (n.read) { return Promise.resolve(); }
        return API.post('/notifications/' + n.id + '/read', {}).then(function () {
            n.read = true;
            if (S.unread > 0) { S.unread -= 1; }
            updateBellBadge();
            if (S.view === 'notifications') { renderNotifications(); }
        }).catch(function () {});
    }
    function loadMoreNotifications() {
        API.get('/notifications', { page: (S.notifications.page || 1) + 1 }).then(function (res) {
            S.notifications.items = S.notifications.items.concat(res.data || []);
            S.notifications.meta = res.meta || {};
            S.notifications.page = (S.notifications.page || 1) + 1;
            renderNotifications();
        }).catch(function (err) { toast(errMessage(err), 'bad'); });
    }

    /* ------------------------------ more / profile ------------------------------ */
    function viewMore() {
        var u = S.user;
        var b = u.business;
        var html = '<div class="card"><div class="profile-card">' +
            '<div class="big-av">' + esc(initials(u.name)) + '</div>' +
            '<div style="min-width:0"><div style="font-weight:800;font-size:17px">' + esc(u.name) + '</div>' +
            '<div style="font-size:13px;color:var(--muted)">' + esc(roleLabel(u.role)) + '</div>' +
            '<div style="font-size:12px;color:var(--muted)">' + esc(u.email || '') + '</div></div></div>' +
            (b ? '<div style="margin-top:14px">' + kv(t('business'), b.name) + kv(t('status'), t(b.status || 'active')) +
                (b.subscription_expires_at ? kv(t('expires'), b.subscription_expires_at) : '') + '</div>' : '') +
            '</div>';

        html += '<div class="section-title"><h2>' + esc(t('language')) + '</h2></div>' +
            '<div class="seg"><button type="button" data-action="set-locale" data-lang="en" class="' + (I18N.locale === 'en' ? 'on' : '') + '">English</button>' +
            '<button type="button" data-action="set-locale" data-lang="sw" class="' + (I18N.locale === 'sw' ? 'on' : '') + '">Kiswahili</button></div>';

        html += '<div class="section-title"><h2>' + esc(t('more')) + '</h2></div><div class="card more-list" style="padding:4px 14px">';
        if (u.modules && u.modules.customers) {
            html += menuRow('customers', 'users', t('customers'), '');
        }
        html += menuRow('change-password', 'lock', t('change_password'), '');
        html += menuRow('server', 'server', t('server'), API.state.base.replace(/^https?:\/\//, '').split('/')[0]);
        var ver = window.AndroidBridge && AndroidBridge.appVersion ? AndroidBridge.appVersion() : '1.0.0';
        html += menuRow('about', 'globe', t('about') + ' · ' + t('app_version') + ' ' + ver, window.AndroidBridge ? 'Android' : 'Web');
        html += '</div>';
        html += '<div style="margin-top:16px"><button class="btn danger block" data-action="logout">' + ico('logout') + esc(t('logout')) + '</button></div>';
        viewEl.innerHTML = html;
    }
    function menuRow(action, icon, title, sub) {
        return '<button class="row" data-action="' + action + '"><span class="menu-ic">' + ico(icon) + '</span>' +
            '<span class="r-main"><span class="r-title">' + esc(title) + '</span>' +
            (sub ? '<span class="r-sub">' + esc(sub) + '</span>' : '') + '</span>' +
            '<span class="chev">' + ico('chev', 16) + '</span></button>';
    }
    function viewCustomers() {
        viewEl.innerHTML = '<div class="search-wrap">' + ico('search') +
            '<input class="input" id="custSearch" type="search" placeholder="' + esc(t('search_customers')) + '" value="' + esc(S.customers.q) + '"></div>' +
            '<div class="card" style="padding:6px 14px" id="custList">' + loadingHtml() + '</div>';
        var timer = null;
        var input = q('#custSearch', viewEl);
        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () { S.customers.q = input.value.trim(); loadCustomers(); }, 400);
        });
        loadCustomers();
    }
    function loadCustomers() {
        API.get('/customers', { q: S.customers.q, page: 1 }).then(function (res) {
            var items = res.data || [];
            S.customers.items = items;
            var el = q('#custList', viewEl);
            if (!el) { return; }
            if (!items.length) { el.innerHTML = '<div class="empty">' + ico('users') + esc(t('no_customers')) + '</div>'; return; }
            el.innerHTML = items.map(function (c) {
                return '<button class="row" data-action="open-customer" data-id="' + c.id + '">' +
                    '<span class="r-ic">' + esc(initials(c.name)) + '</span>' +
                    '<span class="r-main"><span class="r-title">' + esc(c.name) + '</span><span class="r-sub">' + esc(c.phone) + (c.email ? ' · ' + esc(c.email) : '') + '</span></span>' +
                    '<span class="r-side"><span class="pill grey">' + esc(c.requests_count || 0) + '</span></span></button>';
            }).join('');
        }).catch(function (err) { var el = q('#custList', viewEl); if (el) { el.innerHTML = errorHtml(errMessage(err)); } });
    }
    function viewCustomer() {
        viewEl.innerHTML = loadingHtml();
        API.get('/customers/' + S.params.id).then(function (res) {
            var c = res.data;
            var html = '<button class="back-btn" data-action="back">' + ico('back') + '</button>' +
                '<div class="card"><div class="profile-card"><div class="big-av">' + esc(initials(c.name)) + '</div>' +
                '<div><div style="font-weight:800;font-size:17px">' + esc(c.name) + '</div>' +
                '<div style="font-size:13px;color:var(--muted)">' + esc(c.phone) + '</div>' +
                (c.email ? '<div style="font-size:12px;color:var(--muted)">' + esc(c.email) + '</div>' : '') + '</div></div>' +
                (c.address ? '<div style="margin-top:12px">' + kv(t('profile'), c.address) + '</div>' : '') + '</div>' +
                '<div class="section-title"><h2>' + esc(t('requests')) + '</h2></div>' +
                '<div class="card" style="padding:6px 14px">' + requestRows(c.requests, t('no_requests')) + '</div>';
            viewEl.innerHTML = html;
        }).catch(function (err) { viewEl.innerHTML = errorHtml(errMessage(err)); });
    }
    function sheetLogout() {
        openSheet('<h3>' + esc(t('logout')) + '</h3><div style="font-size:14px;margin-bottom:14px">' + esc(t('logout_confirm')) + '</div>' +
            '<div class="sheet-actions"><button class="btn ghost" data-action="close-sheet">' + esc(t('cancel')) + '</button>' +
            '<button class="btn danger" id="logoutYes">' + esc(t('logout')) + '</button></div>');
        q('#logoutYes', sheetRoot).addEventListener('click', function () {
            closeSheet();
            doLogout(false);
        });
    }
    function doLogout(silent) {
        var token = API.state.token;
        API.setToken('');
        S.user = null; S.stack = []; S.dash = null; S.lookups = null; S.detail = null;
        S.requests = { items: [], meta: {}, page: 1, loading: false };
        S.income = { items: [], meta: {}, page: 1 };
        S.expenses = { items: [], meta: {}, page: 1 };
        S.notifications = { items: [], meta: {}, page: 1 };
        S.customers = { items: [], meta: {}, page: 1, q: '' };
        S.businesses = { items: [], meta: {}, page: 1, q: '', status: '' };
        S.unread = 0; S.lastUnread = null;
        if (token) {
            fetch(API.state.base.replace(/\/$/, '') + '/auth/logout', { method: 'POST', headers: { Authorization: 'Bearer ' + token, Accept: 'application/json' } }).catch(function () {});
        }
        stopPolling();
        viewLogin();
        if (!silent) { toast(t('logout'), 'ok'); }
    }

    /* ------------------------------ super admin: businesses ------------------------------ */
    function viewBusinesses() {
        viewEl.innerHTML = '<div class="search-wrap">' + ico('search') +
            '<input class="input" id="bizSearch" type="search" placeholder="' + esc(t('search_requests')) + '" value="' + esc(S.businesses.q) + '"></div>' +
            '<div class="chips">' + [['', t('all')], ['active', t('active')], ['expired', t('expired')], ['suspended', t('suspended')]].map(function (c) {
                return '<button type="button" class="chip ' + (S.businesses.status === c[0] ? 'on' : '') + '" data-action="biz-chip" data-status="' + c[0] + '">' + esc(c[1]) + '</button>';
            }).join('') + '</div>' +
            '<div class="card" style="padding:6px 14px" id="bizList">' + loadingHtml() + '</div>';
        var timer = null;
        var input = q('#bizSearch', viewEl);
        if (input) {
            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { S.businesses.q = input.value.trim(); loadBusinesses(); }, 400);
            });
        }
        loadBusinesses();
    }
    function loadBusinesses() {
        API.get('/super-admin/businesses', { q: S.businesses.q, status: S.businesses.status, page: 1 }).then(function (res) {
            S.businesses.items = res.data || [];
            S.businesses.meta = res.meta || {};
            var el = q('#bizList', viewEl);
            if (el) { el.innerHTML = businessRows(S.businesses.items, t('no_businesses')); }
        }).catch(function (err) { var el = q('#bizList', viewEl); if (el) { el.innerHTML = errorHtml(errMessage(err)); } });
    }
    function viewBusiness() {
        viewEl.innerHTML = loadingHtml();
        API.get('/super-admin/businesses/' + S.params.id).then(function (res) {
            var b = res.data;
            S.biz = b;
            var html = '<button class="back-btn" data-action="back">' + ico('back') + '</button>' +
                '<div class="card"><div class="detail-head"><div><div class="ref">' + esc(b.name) + '</div>' +
                '<div class="sub">' + esc(b.slug) + ' · ' + esc(b.email || '') + '</div></div>' + pill(b.status, t(b.status || 'active')) + '</div>' +
                '<div class="action-bar">' +
                (b.status !== 'active' ? '<button class="btn brand sm" data-action="biz-activate" data-id="' + b.id + '">' + esc(t('activate')) + '</button>' : '') +
                (b.status === 'active' ? '<button class="btn danger sm" data-action="sheet-suspend" data-id="' + b.id + '">' + esc(t('suspend')) + '</button>' : '') +
                '<button class="btn ghost sm" data-action="biz-extend" data-id="' + b.id + '" data-days="30">' + esc(t('extend_30')) + '</button>' +
                '<button class="btn ghost sm" data-action="biz-extend" data-id="' + b.id + '" data-days="90">' + esc(t('extend_90')) + '</button>' +
                '</div></div>';
            html += '<div class="grid-3" style="margin-top:12px">' +
                tile(t('requests_count'), b.requests_count === null ? '—' : b.requests_count, '') +
                tile(t('users_count'), b.users_count === null ? '—' : b.users_count, '') +
                tile(t('jobs_count'), b.jobs_count === null ? '—' : b.jobs_count, '') + '</div>';
            html += '<div class="section-title"><h2>' + esc(t('subscription')) + '</h2></div><div class="card">' +
                kv(t('status'), t(b.status || 'active')) +
                kv(t('since'), b.subscription_starts_at || '—') +
                kv(t('expires'), b.subscription_expires_at || '—') +
                (b.phone ? kv(t('phone'), b.phone) : '') +
                (b.address ? kv(t('profile'), b.address) : '') + '</div>';
            if (b.admins && b.admins.length) {
                html += '<div class="section-title"><h2>' + esc(t('admins')) + '</h2></div><div class="card">' +
                    b.admins.map(function (a) { return kv(a.name, a.email || a.username); }).join('') + '</div>';
            }
            html += '<div class="section-title"><h2>' + esc(t('recent_requests')) + '</h2></div><div class="card" style="padding:6px 14px">' +
                requestRows(b.recent_requests, t('no_requests')) + '</div>';
            viewEl.innerHTML = html;
        }).catch(function (err) { viewEl.innerHTML = errorHtml(errMessage(err)); });
    }

    /* ------------------------------ session / polling ------------------------------ */
    var pollTimer = null;
    function startPolling() {
        stopPolling();
        var seconds = (window.MBSMP_CONFIG && window.MBSMP_CONFIG.pollSeconds) || 45;
        pollTimer = setInterval(function () {
            if (!S.user || document.hidden) { return; }
            pollUnread();
        }, Math.max(15, seconds) * 1000);
    }
    function stopPolling() { if (pollTimer) { clearInterval(pollTimer); pollTimer = null; } }
    function pollUnread() {
        API.get('/notifications/unread').then(function (res) {
            var u = res.data.unread;
            S.unread = u;
            updateBellBadge();
            if (S.lastUnread !== null && u > S.lastUnread && window.AndroidBridge && AndroidBridge.notify) {
                var latest = res.data.latest && res.data.latest[0];
                if (latest) { AndroidBridge.notify(latest.title, latest.message); }
            }
            S.lastUnread = u;
        }).catch(function () {});
    }
    window.addEventListener('mbsmp:unauthorized', function () {
        if (!S.user) { return; }
        doLogout(true);
        toast(t('session_expired'), 'bad');
    });

    /* ------------------------------ global event wiring ------------------------------ */
    document.addEventListener('click', function (ev) {
        var closer = ev.target.closest ? ev.target.closest('[data-close]') : null;
        if (closer && ev.target === closer) { closeSheet(); return; }
        var el = ev.target.closest ? ev.target.closest('[data-action]') : null;
        if (el) { handleAction(el.getAttribute('data-action'), el, ev); return; }
        var opener = ev.target.closest ? ev.target.closest('[data-open-request]') : null;
        if (opener) { go('request', { id: opener.getAttribute('data-open-request') }); }
    });

    function handleAction(action, el, ev) {
        var id = el.getAttribute('data-id');
        switch (action) {
            case 'tab':
                var tab = el.getAttribute('data-tab');
                if (tab === 'requests') { S.filters = { status: '', q: '' }; S.requests.items = []; }
                if (tab === 'finance') { S.income.items = []; S.expenses.items = []; }
                S.stack = [];
                go(tab, {}, { noStack: true });
                break;
            case 'close-sheet': closeSheet(); break;
            case 'back': closeSheet(); back(); break;
            case 'bell': go('notifications'); break;
            case 'refresh': refresh(); break;
            case 'home-range':
                S.homeRange = el.getAttribute('data-range');
                renderHome();
                break;
            case 'open-request': closeSheet(); go('request', { id: id }); break;
            case 'open-business': closeSheet(); go('business', { id: id }); break;
            case 'open-customer': go('customer', { id: id }); break;
            case 'req-chip':
                S.filters.status = el.getAttribute('data-status');
                qa('.chip', viewEl).forEach(function (c) { c.classList.remove('on'); });
                el.classList.add('on');
                loadRequests(true);
                break;
            case 'req-more':
                S.requests.page += 1;
                loadRequests(false);
                break;
            case 'req-reload': loadRequests(true); break;
            case 'download': downloadAttachment(id); break;
            case 'sheet-status': sheetStatus(); break;
            case 'sheet-assign': sheetAssign(); break;
            case 'sheet-note': sheetNote(); break;
            case 'sheet-upload': sheetUpload(); break;
            case 'quick-income': sheetIncome(); break;
            case 'quick-expense': sheetExpense(); break;
            case 'fin-range': S.financeRange = el.getAttribute('data-range'); renderFinance(); break;
            case 'fin-tab': S.financeTab = el.getAttribute('data-tab'); renderFinance(); break;
            case 'fin-more': loadMoreFinance(el.getAttribute('data-tab')); break;
            case 'open-notif': sheetNotification(id); break;
            case 'notif-read-all':
                API.post('/notifications/read-all', {}).then(function () {
                    (S.notifications.items || []).forEach(function (n) { n.read = true; });
                    S.notifications.meta.unread = 0;
                    S.unread = 0;
                    updateBellBadge();
                    renderNotifications();
                }).catch(function (err) { toast(errMessage(err), 'bad'); });
                break;
            case 'notif-more': loadMoreNotifications(); break;
            case 'customers': go('customers'); break;
            case 'change-password': sheetPassword(); break;
            case 'server': sheetServer(); break;
            case 'about':
                toast(t('app_name') + ' · ' + t('app_version') + ' ' + ((window.AndroidBridge && AndroidBridge.appVersion) ? AndroidBridge.appVersion() : '1.0.0'), 'ok');
                break;
            case 'logout': sheetLogout(); break;
            case 'set-locale':
                var lang = el.getAttribute('data-lang');
                I18N.setLocale(lang);
                API.put('/me/locale', { locale: lang }).then(function (res) {
                    if (res.data) { applyUser(res.data); }
                    render();
                }).catch(function (err) { toast(errMessage(err), 'bad'); });
                break;
            case 'biz-chip':
                S.businesses.status = el.getAttribute('data-status');
                qa('.chip', viewEl).forEach(function (c) { c.classList.remove('on'); });
                el.classList.add('on');
                loadBusinesses();
                break;
            case 'biz-activate':
                API.post('/super-admin/businesses/' + id + '/activate', {}).then(function (res) {
                    toast(res.message || t('saved'), 'ok');
                    viewBusiness();
                }).catch(function (err) { toast(errMessage(err), 'bad'); });
                break;
            case 'biz-extend':
                API.post('/super-admin/businesses/' + id + '/extend', { days: Number(el.getAttribute('data-days')), action: 'extended' }).then(function (res) {
                    toast(res.message || t('saved'), 'ok');
                    viewBusiness();
                }).catch(function (err) { toast(errMessage(err), 'bad'); });
                break;
            case 'sheet-suspend':
                var biz = (S.biz && String(S.biz.id) === String(id)) ? S.biz : { id: id, name: '' };
                sheetSuspend(biz);
                break;
        }
    }

    /* Android hardware back button: close sheet → previous screen → exit hint. */
    window.__androidBack = function () {
        if (sheetRoot && sheetRoot.innerHTML) { closeSheet(); return true; }
        if (!S.user) { return false; }
        if (S.view !== 'home' || S.stack.length) {
            if (S.stack.length) { back(); } else { go('home', {}, { noStack: true }); }
            return true;
        }
        return false;
    };
    window.__nativeReady = function () { /* bridge is ready; nothing to push */ };

    /* ------------------------------ boot ------------------------------ */
    function hideBoot() {
        if (!bootEl) { return; }
        bootEl.classList.add('hide');
        setTimeout(function () { bootEl.hidden = true; }, 420);
    }
    function boot() {
        bootEl = document.getElementById('boot');
        topbarEl = document.getElementById('topbar');
        viewEl = document.getElementById('view');
        tabbarEl = document.getElementById('tabbar');
        sheetRoot = document.getElementById('sheet-root');
        toastRoot = document.getElementById('toast-root');
        document.documentElement.setAttribute('lang', I18N.locale);

        API.get('/meta').then(function (res) { S.meta = res.data; }).catch(function () {}).then(function () {
            if (!API.state.token) {
                viewLogin();
                hideBoot();
                return;
            }
            API.get('/me').then(function (res) {
                applyUser(res.data);
                S.view = 'home';
                render();
                startPolling();
                pollUnread();
                hideBoot();
            }).catch(function () {
                API.setToken('');
                viewLogin();
                hideBoot();
            });
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
