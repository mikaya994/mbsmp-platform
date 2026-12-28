(function () {
  'use strict';

  // ---------- Theme (light / dark) ----------
  var themeKey = 'mbsmp-theme';
  function applyTheme(theme) {
    document.documentElement.setAttribute('data-bs-theme', theme);
    document.querySelectorAll('[data-theme-icon]').forEach(function (el) {
      el.className = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars';
    });
  }
  function currentTheme() {
    return document.documentElement.getAttribute('data-bs-theme') || 'light';
  }
  applyTheme(localStorage.getItem(themeKey) || 'light');
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-theme-toggle]');
    if (btn) {
      var next = currentTheme() === 'dark' ? 'light' : 'dark';
      localStorage.setItem(themeKey, next);
      applyTheme(next);
    }
    var sidebarToggle = e.target.closest('[data-sidebar-toggle]');
    if (sidebarToggle) {
      document.querySelector('.sidebar').classList.toggle('show');
      var bd = document.querySelector('.sidebar-backdrop');
      if (bd) bd.classList.toggle('show');
    }
    var bd = e.target.closest('.sidebar-backdrop');
    if (bd) {
      bd.classList.remove('show');
      document.querySelector('.sidebar').classList.remove('show');
    }
  });

  // ---------- Confirm dialogs ----------
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var msg = form.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
      e.preventDefault();
    }
  });

  // ---------- Alerts auto-dismiss ----------
  window.setTimeout(function () {
    document.querySelectorAll('.alert-auto-dismiss').forEach(function (el) {
      el.classList.add('fade');
      el.classList.remove('show');
      window.setTimeout(function () { el.remove(); }, 300);
    });
  }, 6000);

  // ---------- Copy to clipboard ----------
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-copy]');
    if (!btn) return;
    var text = btn.getAttribute('data-copy');
    if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(function () {
        var old = btn.innerHTML;
        btn.innerHTML = '<i class="bi bi-check2"></i> Copied';
        window.setTimeout(function () { btn.innerHTML = old; }, 1500);
      });
    }
  });

  // ---------- Notifications dropdown ----------
  var notifMenu = document.getElementById('notifDropdown');
  if (notifMenu) {
    var url = notifMenu.getAttribute('data-url');
    var render = function (data) {
      var badge = document.querySelector('[data-notif-badge]');
      if (badge) {
        badge.textContent = data.unread > 99 ? '99+' : data.unread;
        badge.classList.toggle('d-none', data.unread === 0);
      }
      var list = document.getElementById('notifList');
      if (!list) return;
      if (!data.items.length) {
        list.innerHTML = '<div class="p-3 text-center text-secondary small">No notifications yet.</div>';
        return;
      }
      list.innerHTML = data.items.map(function (n) {
        var inner = '<div class="d-flex gap-2"><div class="flex-grow-1"><div class="notif-title">' + (n.read ? '' : '<span class="badge bg-primary me-1">&bull;</span>') + escapeHtml(n.title) + '</div>' +
          '<div class="notif-msg">' + escapeHtml(n.message) + '</div><div class="notif-time">' + escapeHtml(n.time) + '</div></div></div>';
        if (n.url) {
          return '<a class="notif-item ' + (n.read ? '' : 'unread') + '" href="' + escapeAttr(n.url) + '">' + inner + '</a>';
        }
        return '<div class="notif-item ' + (n.read ? '' : 'unread') + '">' + inner + '</div>';
      }).join('');
    };
    notifMenu.addEventListener('show.bs.dropdown', function () {
      fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(render).catch(function () {});
    });
  }

  function escapeHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }
  function escapeAttr(s) { return escapeHtml(s); }

  // ---------- Language switch: keep the page and any unsaved form input ----------
  (function () {
    var SNAP_KEY = 'mbsmp-lang-form-snapshot';
    document.addEventListener('click', function (e) {
      var link = e.target.closest('[data-lang-switch]');
      if (!link) return;
      try {
        var snapshot = {};
        document.querySelectorAll('form').forEach(function (form, fi) {
          form.querySelectorAll('input[name], select[name], textarea[name]').forEach(function (el) {
            if (el.type === 'hidden' || el.name === '_token' || el.name === '_method') return;
            var key = fi + ':' + el.name + ':' + (el.value && el.type !== 'checkbox' && el.type !== 'radio' ? '' : '');
            if (el.type === 'checkbox' || el.type === 'radio') {
              snapshot[fi + ':' + el.name] = el.checked;
            } else {
              snapshot[fi + ':' + el.name] = el.value;
            }
          });
        });
        sessionStorage.setItem(SNAP_KEY, JSON.stringify(snapshot));
      } catch (err) { /* storage unavailable: ignore */ }
    });
    try {
      var raw = sessionStorage.getItem(SNAP_KEY);
      if (!raw) return;
      sessionStorage.removeItem(SNAP_KEY);
      var data = JSON.parse(raw);
      document.querySelectorAll('form').forEach(function (form, fi) {
        form.querySelectorAll('input[name], select[name], textarea[name]').forEach(function (el) {
          var key = fi + ':' + el.name;
          if (!(key in data)) return;
          if (el.type === 'checkbox' || el.type === 'radio') {
            el.checked = !!data[key];
          } else {
            el.value = data[key];
          }
        });
      });
    } catch (err) { /* ignore */ }
  })();
})();
