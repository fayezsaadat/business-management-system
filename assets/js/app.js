/* =====================================================================
   Bizora — global UI behaviour (theme, sidebar, notifications,
   animated counters, chart helpers, reveal animations)
   ===================================================================== */
(function () {
    'use strict';

    /* ---------------------- Theme toggle ---------------------- */
    var themeBtn = document.getElementById('themeToggle');
    function themeIcon() {
        var t = document.documentElement.getAttribute('data-bs-theme') || 'light';
        if (themeBtn) themeBtn.innerHTML = t === 'dark' ? '<i class="bi bi-sun"></i>' : '<i class="bi bi-moon-stars"></i>';
    }
    themeIcon();
    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var cur = document.documentElement.getAttribute('data-bs-theme') || 'light';
            var next = cur === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', next);
            localStorage.setItem('bms-theme', next);
            themeIcon();
            document.dispatchEvent(new CustomEvent('bms:theme'));
        });
    }

    /* ---------------------- Sidebar (mobile) ---------------------- */
    var sidebar = document.getElementById('appSidebar'),
        backdrop = document.getElementById('sidebarBackdrop'),
        toggle = document.getElementById('sidebarToggle');
    function closeSidebar() { if (sidebar) sidebar.classList.remove('show'); if (backdrop) backdrop.classList.remove('show'); }
    if (toggle) toggle.addEventListener('click', function () {
        sidebar.classList.toggle('show');
        backdrop.classList.toggle('show', sidebar.classList.contains('show'));
    });
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    /* ---------------------- Confirm dialogs ---------------------- */
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (ev) {
            if (!confirm(el.getAttribute('data-confirm') || 'Are you sure?')) {
                ev.preventDefault(); ev.stopPropagation();
            }
        });
    });
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (ev) {
            if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
        });
    });

    /* ----------------- Animated counters ----------------- */
    function animateCount(el) {
        var target  = parseFloat(el.getAttribute('data-target') || '0');
        var money   = el.getAttribute('data-format') === 'money';
        var symbol  = el.getAttribute('data-symbol') || '';
        var dur     = 900, start = null;
        var decimals = money ? 2 : 0;
        function fmt(v) {
            var s = v.toLocaleString(undefined, { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
            return money ? symbol + s : s;
        }
        function step(ts) {
            if (!start) start = ts;
            var p = Math.min(1, (ts - start) / dur);
            var eased = 1 - Math.pow(1 - p, 3); /* easeOutCubic */
            el.textContent = fmt(target * eased);
            if (p < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }
    document.querySelectorAll('.count-up').forEach(animateCount);

    /* ----------------- Reveal on scroll ----------------- */
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting && !en.target.classList.contains('reveal')) {
                    en.target.classList.add('reveal');
                    io.unobserve(en.target);
                }
            });
        }, { threshold: .08 });
        document.querySelectorAll('[data-reveal]').forEach(function (el) { io.observe(el); });
    }

    /* ---------------------- Notifications ---------------------- */
    var bell = document.getElementById('notifBell');
    if (bell && window.BMS) {
        var countEl = document.getElementById('notifCount'),
            listEl = document.getElementById('notifList'),
            readAllBtn = document.getElementById('notifReadAll');

        function iconFor(type) {
            return { info: 'bi-info-circle', success: 'bi-check-circle', warning: 'bi-exclamation-triangle', danger: 'bi-x-octagon' }[type] || 'bi-bell';
        }
        function timeAgo(iso) {
            var diff = (Date.now() - new Date(iso.replace(' ', 'T'))) / 1000;
            if (diff < 60) return 'just now';
            if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
            if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
            return Math.floor(diff / 86400) + 'd ago';
        }
        function escapeHtml(s) {
            var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML;
        }
        function loadNotifs() {
            fetch(window.BMS.base + 'api/notifications.php', { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.count > 0) {
                        countEl.textContent = data.count > 99 ? '99+' : data.count;
                        countEl.classList.remove('d-none');
                    } else { countEl.classList.add('d-none'); }

                    if (!data.items.length) {
                        listEl.innerHTML = '<div class="px-3 py-3 text-muted small">No notifications yet.</div>';
                        return;
                    }
                    listEl.innerHTML = data.items.map(function (n) {
                        var href = n.link ? window.BMS.base + n.link : '#';
                        return '<a class="notification-item ' + (n.is_read == 0 ? 'unread' : '') + '" href="' + escapeHtml(href) + '" data-notif="' + n.id + '">' +
                            '<span class="icon notif-' + escapeHtml(n.type) + '"><i class="bi ' + iconFor(n.type) + '"></i></span>' +
                            '<span class="flex-grow-1" style="min-width:0">' +
                            '<span class="d-block fw-semibold small text-truncate">' + escapeHtml(n.title) + '</span>' +
                            '<span class="d-block text-muted small text-truncate">' + escapeHtml(n.message || '') + '</span>' +
                            '<span class="d-block text-muted" style="font-size:.7rem">' + timeAgo(n.created_at) + '</span>' +
                            '</span></a>';
                    }).join('');
                })
                .catch(function () { /* silent */ });
        }

        listEl.addEventListener('click', function (ev) {
            var a = ev.target.closest('[data-notif]');
            if (!a) return;
            var fd = new FormData();
            fd.append('action', 'read'); fd.append('id', a.getAttribute('data-notif'));
            fetch(window.BMS.base + 'api/notifications.php', { method: 'POST', body: fd, credentials: 'same-origin' });
        });
        if (readAllBtn) readAllBtn.addEventListener('click', function () {
            var fd = new FormData(); fd.append('action', 'read_all');
            fetch(window.BMS.base + 'api/notifications.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(loadNotifs);
        });

        loadNotifs();
        setInterval(loadNotifs, 30000);
    }

    /* ---------------------- Chart helpers ---------------------- */
    window.bmsChartDefaults = function () {
        var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        if (window.Chart) {
            Chart.defaults.color = dark ? '#8b93b8' : '#64748b';
            Chart.defaults.borderColor = dark ? 'rgba(148,163,184,.12)' : 'rgba(15,23,42,.06)';
            Chart.defaults.font.family = "'Inter','Vazirmatn','Segoe UI',system-ui,sans-serif";
            Chart.defaults.plugins.tooltip.backgroundColor = dark ? '#1e293b' : '#0f172a';
            Chart.defaults.plugins.tooltip.padding = 10;
            Chart.defaults.plugins.tooltip.cornerRadius = 10;
            Chart.defaults.plugins.tooltip.titleFont = { weight: '700' };
        }
    };
    window.bmsGradient = function (ctx, rgb, aTop, aBottom) {
        var g = ctx.createLinearGradient(0, 0, 0, 320);
        g.addColorStop(0, 'rgba(' + rgb + ',' + aTop + ')');
        g.addColorStop(1, 'rgba(' + rgb + ',' + aBottom + ')');
        return g;
    };
    window.bmsChartDefaults();
})();
