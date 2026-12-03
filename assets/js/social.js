/* MAKASI — Espace social : amis, messagerie, défis */
(function () {
  'use strict';
  const friendsList = document.getElementById('friends-list');
  const searchInput = document.getElementById('user-search');
  const searchResults = document.getElementById('search-results');
  const chatBody = document.getElementById('chat-body');
  const chatHead = document.getElementById('chat-head');
  const chatForm = document.getElementById('chat-form');
  const chatInput = document.getElementById('chat-input');
  let currentFriend = null;
  let lastMsgId = 0;

  const fmt = n => Number(n).toLocaleString('fr-FR');

  async function loadFeed() {
    const d = await api('api/v1/social/feed');
    if (!d.ok) return;
    renderFriends(d.friends);
    renderRequests(d.requests);
    renderInvitations(d.invitations);
  }

  function renderFriends(friends) {
    document.getElementById('friends-count').textContent = friends.length ? '(' + friends.length + ')' : '';
    if (!friends.length) {
      friendsList.innerHTML = '<div class="notif-empty">Aucun ami pour l\'instant.<br>Recherchez des joueurs ci-dessus !</div>';
      return;
    }
    friendsList.innerHTML = friends.map(f => `
      <div class="friend-item ${currentFriend && currentFriend.id === f.id ? 'active' : ''}" data-id="${f.id}" data-name="${escHtml(f.username)}" data-avatar="${escHtml(f.avatar)}" data-level="${f.level ?? 0}">
        ${avatarTag(f.avatar, f.username, 38)}
        <div class="f-main">
          <div class="f-name">${escHtml(f.username)}</div>
          <div class="f-status">${f.in_game ? '🎮 En partie' : 'Disponible'} · Niv. ${f.level ?? 0}</div>
        </div>
        ${f.unread > 0 ? `<span class="unread-badge">${f.unread}</span>` : ''}
        <span class="presence ${f.in_game ? 'in-game' : 'online'}"></span>
      </div>`).join('');
    friendsList.querySelectorAll('.friend-item').forEach(el => {
      el.addEventListener('click', () => openChat(el));
    });
  }

  function avatarTag(avatar, username, size) {
    const palettes = { v1: ['#8b5cf6','#d946ef'], v2: ['#0ea5e9','#22d3ee'], v3: ['#f59e0b','#ef4444'],
      v4: ['#10b981','#84cc16'], v5: ['#ec4899','#f97316'], v6: ['#6366f1','#0ea5e9'] };
    if (avatar === 'bot') return `<span class="avatar" style="width:${size}px;height:${size}px;background:linear-gradient(135deg,#0ea5e9,#6366f1);font-size:${size * 0.5}px">🤖</span>`;
    const [c1, c2] = palettes[avatar] || palettes.v1;
    return `<span class="avatar" style="width:${size}px;height:${size}px;background:linear-gradient(135deg,${c1},${c2});font-size:${size * 0.42}px">${escHtml((username || '?')[0].toUpperCase())}</span>`;
  }

  function renderRequests(requests) {
    const card = document.getElementById('requests-card');
    const badge = document.getElementById('req-count');
    card.classList.toggle('hidden', !requests.length);
    badge.classList.toggle('hidden', !requests.length);
    badge.textContent = requests.length;
    document.getElementById('requests-list').innerHTML = requests.map(r => `
      <div class="history-item">
        ${avatarTag(r.avatar, r.username, 38)}
        <div class="h-main"><div class="h-title">${escHtml(r.username)}</div><div class="h-sub">il y a ${timeAgo(r.created_at)}</div></div>
        <div style="display:flex;gap:6px">
          <button class="btn btn-green btn-sm" data-accept="${r.id}">✓</button>
          <button class="btn btn-danger btn-sm" data-reject="${r.id}">✕</button>
        </div>
      </div>`).join('');
    document.querySelectorAll('[data-accept]').forEach(b => b.addEventListener('click', async () => {
      const res = await api('api/v1/friends/requests/' + b.dataset.accept + '/accept', { method: 'POST' });
      toast(res.message || 'Fait !', res.ok ? 'success' : 'error'); loadFeed();
    }));
    document.querySelectorAll('[data-reject]').forEach(b => b.addEventListener('click', async () => {
      await api('api/v1/friends/requests/' + b.dataset.reject + '/reject', { method: 'POST' });
      loadFeed();
    }));
  }

  function renderInvitations(invitations) {
    const card = document.getElementById('invitations-card');
    card.classList.toggle('hidden', !invitations.length);
    document.getElementById('invitations-list').innerHTML = invitations.map(i => `
      <div class="invite-card">
        ${avatarTag(i.sender_avatar, i.sender_name, 42)}
        <div class="i-main">
          <div class="i-title">${escHtml(i.sender_name)} vous défie !</div>
          <div class="i-sub">${escHtml(i.game_name)} · File ${escHtml(i.queue_name)} · Engagement ${fmt(i.entry_amount)} 🪙</div>
        </div>
        <div class="i-actions">
          <button class="btn btn-primary btn-sm" data-inv-accept="${i.id}">Accepter</button>
          <button class="btn btn-danger btn-sm" data-inv-reject="${i.id}">✕</button>
        </div>
      </div>`).join('');
    document.querySelectorAll('[data-inv-accept]').forEach(b => b.addEventListener('click', async () => {
      b.disabled = true;
      const res = await api('api/v1/invitations/' + b.dataset.invAccept + '/accept', { method: 'POST' });
      if (res.ok) location.href = res.redirect;
      else { toast(res.error || 'Erreur', 'error'); b.disabled = false; }
    }));
    document.querySelectorAll('[data-inv-reject]').forEach(b => b.addEventListener('click', async () => {
      await api('api/v1/invitations/' + b.dataset.invReject + '/reject', { method: 'POST' });
      loadFeed();
    }));
  }

  function timeAgo(dt) {
    const s = Math.floor((Date.now() - new Date(dt.replace(' ', 'T')).getTime()) / 1000);
    if (s < 60) return 'à l\'instant';
    if (s < 3600) return Math.floor(s / 60) + ' min';
    if (s < 86400) return Math.floor(s / 3600) + ' h';
    return Math.floor(s / 86400) + ' j';
  }

  // ---------- Recherche ----------
  let searchTimer;
  searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(async () => {
      const q = searchInput.value.trim();
      if (q.length < 2) { searchResults.innerHTML = ''; return; }
      const d = await api('api/v1/users/search?q=' + encodeURIComponent(q));
      if (!d.ok) return;
      searchResults.innerHTML = d.users.length ? d.users.map(u => `
        <div class="history-item">
          ${avatarTag(u.avatar, u.username, 36)}
          <div class="h-main"><div class="h-title" style="font-size:13px">${escHtml(u.username)}</div><div class="h-sub">Niveau ${u.level ?? 0}</div></div>
          ${u.relation === 'accepted' ? '<span class="tiny green">Ami ✓</span>'
            : u.relation === 'pending' ? '<span class="tiny muted">En attente…</span>'
            : `<button class="btn btn-ghost btn-sm" data-add="${u.id}">＋ Ajouter</button>`}
        </div>`).join('') : '<div class="notif-empty">Aucun joueur trouvé.</div>';
      searchResults.querySelectorAll('[data-add]').forEach(b => b.addEventListener('click', async () => {
        const res = await api('api/v1/friends/requests', { method: 'POST', body: { user_id: Number(b.dataset.add) } });
        toast(res.message || res.error, res.ok ? 'success' : 'error');
        if (res.ok) b.outerHTML = '<span class="tiny muted">En attente…</span>';
      }));
    }, 350);
  });

  // ---------- Chat ----------
  async function openChat(el) {
    document.querySelectorAll('.friend-item').forEach(f => f.classList.remove('active'));
    el.classList.add('active');
    currentFriend = { id: Number(el.dataset.id), name: el.dataset.name, avatar: el.dataset.avatar, level: el.dataset.level };
    chatHead.innerHTML = `
      ${avatarTag(currentFriend.avatar, currentFriend.name, 38)}
      <div><div class="ch-name">${escHtml(currentFriend.name)}</div><div class="ch-sub">Niveau ${currentFriend.level}</div></div>
      <div class="ch-actions"><button class="btn btn-primary btn-sm" id="btn-invite">⚔️ Défier</button></div>`;
    document.getElementById('btn-invite').addEventListener('click', () => showInviteModal());
    chatForm.classList.remove('hidden');
    chatBody.innerHTML = '<div class="notif-empty">Chargement…</div>';
    lastMsgId = 0;
    await loadMessages(true);
  }

  async function loadMessages(scroll) {
    if (!currentFriend) return;
    const d = await api('api/v1/messages?user_id=' + currentFriend.id);
    if (!d.ok) return;
    if (d.messages.length === lastCount && !scroll) { lastCount = d.messages.length; return; }
    lastCount = d.messages.length;
    chatBody.innerHTML = d.messages.length ? d.messages.map(m => `
      <div class="msg ${Number(m.sender_id) === currentFriend.id ? 'theirs' : 'mine'}">
        ${escHtml(m.content)}
        <time>${new Date(m.created_at.replace(' ', 'T')).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })}</time>
      </div>`).join('')
      : '<div class="notif-empty">Démarrez la conversation 👋</div>';
    if (scroll) chatBody.scrollTop = chatBody.scrollHeight;
  }
  let lastCount = -1;

  chatForm.addEventListener('submit', async e => {
    e.preventDefault();
    const content = chatInput.value.trim();
    if (!content || !currentFriend) return;
    chatInput.value = '';
    await api('api/v1/messages', { method: 'POST', body: { receiver_id: currentFriend.id, content } });
    loadMessages(true);
  });

  setInterval(() => { loadFeed(); if (currentFriend) loadMessages(false); }, 3500);

  // ---------- Invitation ----------
  function showInviteModal() {
    const modal = document.createElement('div');
    modal.className = 'modal-back';
    modal.innerHTML = `<div class="modal">
      <h3 style="font-family:var(--font-display);margin-bottom:14px">⚔️ Défier ${escHtml(currentFriend.name)}</h3>
      <p class="tiny muted mb-2">Choisissez la file d'attente : l'engagement correspondant sera appliqué aux deux joueurs (PA-005).</p>
      <div class="field"><label>File d'attente</label><select id="inv-queue">
        <option value="1">File F — 1 530 Coins (niveau 0+)</option>
        <option value="2">File E — 2 975 Coins (niveau 3+)</option>
        <option value="3">File D — 5 950 Coins (niveau 13+)</option>
        <option value="4">File C — 11 900 Coins (niveau 28+)</option>
        <option value="5">File B — 23 800 Coins (niveau 48+)</option>
        <option value="6">File A — 44 200 Coins (niveau 72+)</option>
        <option value="7">File S — 85 000 Coins (niveau 100+)</option>
      </select></div>
      <div style="display:flex;gap:10px">
        <button class="btn btn-primary" id="inv-send" style="flex:1">Envoyer le défi</button>
        <button class="btn btn-ghost" id="inv-cancel">Annuler</button>
      </div>
    </div>`;
    document.body.appendChild(modal);
    modal.querySelector('#inv-cancel').addEventListener('click', () => modal.remove());
    modal.querySelector('#inv-send').addEventListener('click', async () => {
      const btn = modal.querySelector('#inv-send');
      btn.disabled = true;
      const res = await api('api/v1/invitations', { method: 'POST', body: { receiver_id: currentFriend.id, queue_id: Number(modal.querySelector('#inv-queue').value) } });
      toast(res.message || res.error, res.ok ? 'success' : 'error');
      if (res.ok) modal.remove(); else btn.disabled = false;
    });
  }

  loadFeed();
})();
