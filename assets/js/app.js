/* MAKASI — JS global : API helper, topbar, notifications, toasts */
(function () {
  'use strict';

  const M = window.MAKASI;

  window.api = async function (path, options = {}) {
    const opts = {
      method: options.method || 'GET',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': M.csrf },
    };
    if (options.body !== undefined) opts.body = JSON.stringify(options.body);
    if (options.form) { delete opts.headers['Content-Type']; opts.body = options.form; }
    const res = await fetch(M.base + path, opts);
    let data = {};
    try { data = await res.json(); } catch (e) { /* ignore */ }
    if (res.status === 401 && M.auth) { location.href = M.base + 'connexion'; return new Promise(() => {}); }
    return data;
  };

  window.toast = function (message, type = 'info') {
    let zone = document.querySelector('.toast-zone');
    if (!zone) { zone = document.createElement('div'); zone.className = 'toast-zone'; document.body.appendChild(zone); }
    const t = document.createElement('div');
    t.className = 'toast ' + (type === 'error' ? 'err' : type === 'success' ? 'ok' : '');
    t.textContent = message;
    zone.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; t.style.transition = '.4s'; setTimeout(() => t.remove(), 400); }, 4200);
  };

  window.refreshTopbar = async function () {
    if (!M.auth) return;
    const s = await api('api/v1/me/summary');
    if (!s.ok) return;
    const coins = document.getElementById('tb-coins');
    if (coins) coins.textContent = Number(s.coins).toLocaleString('fr-FR');
    const lvl = document.getElementById('tb-level');
    if (lvl) lvl.textContent = s.level;
    const xp = document.getElementById('tb-xp');
    if (xp) xp.style.width = s.xp_percent + '%';
    const res = document.getElementById('tb-reserved');
    if (res) {
      if (s.reserved > 0) { res.classList.remove('hidden'); res.textContent = '⟳ ' + Number(s.reserved).toLocaleString('fr-FR'); }
      else res.classList.add('hidden');
    }
    updateNotifDot(s.unread_notifications);
  };

  function updateNotifDot(count) {
    const dot = document.getElementById('notif-dot');
    if (dot) dot.classList.toggle('hidden', !count);
  }

  if (M.auth) {
    refreshTopbar();
    setInterval(refreshTopbar, 15000);

    const btn = document.getElementById('notif-btn');
    const panel = document.getElementById('notif-panel');
    if (btn && panel) {
      btn.addEventListener('click', async (e) => {
        e.stopPropagation();
        panel.classList.toggle('hidden');
        if (!panel.classList.contains('hidden')) loadNotifications();
      });
      document.addEventListener('click', (e) => {
        if (!panel.contains(e.target) && e.target !== btn) panel.classList.add('hidden');
      });
    }

    const readAll = document.getElementById('notif-readall');
    if (readAll) readAll.addEventListener('click', async () => {
      await api('api/v1/notifications/read', { method: 'POST' });
      loadNotifications();
      updateNotifDot(0);
    });
  }

  async function loadNotifications() {
    const list = document.getElementById('notif-list');
    if (!list) return;
    const d = await api('api/v1/notifications');
    if (!d.ok) return;
    list.innerHTML = d.items.length
      ? d.items.map(n => `<div class="notif-item ${n.is_read ? '' : 'unread'}">
          <b>${esc(n.title)}</b>${n.body ? `<small>${esc(n.body)}</small>` : ''}
          <small style="opacity:.6;margin-top:3px">il y a ${esc(n.ago)}</small></div>`).join('')
      : '<div class="notif-empty">Aucune notification pour le moment.</div>';
    updateNotifDot(d.unread);
  }

  function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  }
  window.escHtml = esc;

  // Confirmation des liens de déconnexion
  document.querySelectorAll('.logout-link').forEach(a => {
    a.addEventListener('click', (e) => {
      if (!confirm('Voulez-vous vraiment vous déconnecter ?')) e.preventDefault();
    });
  });
})();
