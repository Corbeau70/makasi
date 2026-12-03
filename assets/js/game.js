/* MAKASI — Arène Puissance 4 : rendu, polling temps réel, fin de partie, revanche */
(function () {
  'use strict';
  const M = window.MAKASI, MCH = window.MATCH;
  const COLS = 7, ROWS = 6;

  const boardEl = document.getElementById('board');
  const turnText = document.getElementById('turn-text');
  const turnTimer = document.getElementById('turn-timer');
  const vsOverlay = document.getElementById('vs-overlay');
  const endOverlay = document.getElementById('end-overlay');
  const btnRematch = document.getElementById('btn-rematch');
  const rematchCount = document.getElementById('rematch-count');
  const rematchStatus = document.getElementById('rematch-status');

  let lastVersion = -1;
  let lastState = null;
  let matchStatus = 'playing';
  let busy = false;
  let rematchRequested = false;
  let rematchDeadline = 0;
  let pollTimer = null;

  // ---------- Rendu ----------
  function buildBoard() {
    boardEl.innerHTML = '';
    for (let c = 0; c < COLS; c++) {
      const col = document.createElement('div');
      col.className = 'p4-col';
      col.dataset.col = c;
      for (let r = 0; r < ROWS; r++) {
        const cell = document.createElement('div');
        cell.className = 'p4-cell';
        cell.dataset.row = r;
        col.appendChild(cell);
      }
      col.addEventListener('click', () => play(c));
      boardEl.appendChild(col);
    }
  }

  function render(state) {
    const win = new Set((state.win_cells || []).map(c => c.col + '-' + c.row));
    for (let c = 0; c < COLS; c++) {
      const col = boardEl.children[c];
      for (let r = 0; r < ROWS; r++) {
        const cell = col.children[r];
        const v = state.board[c][r];
        cell.className = 'p4-cell' + (v ? ' p' + v : '') + (win.has(c + '-' + r) ? ' win-cell' : '');
      }
    }
  }

  function updateTurn(state, myTurn) {
    if (matchStatus !== 'playing') return;
    if (myTurn) {
      turnText.innerHTML = '🟣 <b>À vous de jouer</b> — choisissez une colonne';
    } else {
      turnText.innerHTML = '⏳ Tour de l\'adversaire…';
    }
    boardEl.querySelectorAll('.p4-col').forEach(c => c.classList.toggle('disabled', !myTurn || busy));
  }

  function tickTurnTimer(state) {
    if (matchStatus !== 'playing') { turnTimer.textContent = ''; return; }
    const started = (state.turn_started_at || Math.floor(Date.now() / 1000));
    const left = Math.max(0, MCH.turnSeconds - (Math.floor(Date.now() / 1000) - started));
    turnTimer.textContent = left + 's';
    turnTimer.style.color = left <= 10 ? 'var(--red)' : 'var(--gold)';
  }
  setInterval(() => lastState && tickTurnTimer(lastState), 500);

  // ---------- Actions ----------
  async function play(col) {
    if (busy || matchStatus !== 'playing') return;
    busy = true;
    updateTurn(lastState, false);
    const r = await api('api/v1/matches/' + MCH.id + '/action', { method: 'POST', body: { column: col } });
    if (r.ok) {
      lastState = r.state;
      render(lastState);
      if (r.status === 'finished') {
        finish(r.winner_id, r.result);
      } else {
        busy = false;
        updateTurn(lastState, false);
        poll();
      }
    } else {
      toast(r.error || 'Action refusée', 'error');
      busy = false;
    }
  }

  document.getElementById('btn-abandon').addEventListener('click', async function () {
    if (!confirm('Confirmer l\'abandon ? Votre adversaire remportera la partie.')) return;
    this.disabled = true;
    const r = await api('api/v1/matches/' + MCH.id + '/abandon', { method: 'POST' });
    if (r.ok) {
      matchStatus = 'finished';
      finish(r.winner_id, 'forfeit');
    } else toast(r.error || 'Erreur', 'error');
  });

  // ---------- Fin de partie ----------
  function finish(winnerId, result) {
    matchStatus = 'finished';
    busy = false;
    turnTimer.textContent = '';
    turnText.innerHTML = '🏁 Partie terminée';
    boardEl.querySelectorAll('.p4-col').forEach(c => c.classList.add('disabled'));

    const draw = winnerId === null || winnerId === 0;
    window.__iWon = !draw && winnerId === MCH.myUserId;
    const emoji = document.getElementById('end-emoji');
    const title = document.getElementById('end-title');
    if (draw) { emoji.textContent = '🤝'; title.textContent = 'Match nul'; }
    else if (window.__iWon) { emoji.textContent = '🏆'; title.textContent = 'Victoire !'; }
    else { emoji.textContent = '💀'; title.textContent = 'Défaite'; }

    const entry = MCH.entryAmount;
    document.getElementById('end-rewards').innerHTML = draw
      ? `<div class="end-pill"><b class="green">+${fmt(entry)} 🪙</b>Engagement remboursé</div>
         <div class="end-pill"><b>+3 XP</b>Expérience</div>`
      : (window.__iWon
        ? `<div class="end-pill"><b class="gold">+${fmt(entry * 2)} 🪙</b>Récompense</div>
           <div class="end-pill"><b>+5 XP</b>Expérience</div>`
        : `<div class="end-pill"><b class="red">-${fmt(entry)} 🪙</b>Engagement perdu</div>
           <div class="end-pill"><b>+1 XP</b>Expérience</div>`);

    endOverlay.classList.remove('hidden');
    startRematchCountdown();
    refreshTopbar();
  }

  function fmt(n) { return Number(n).toLocaleString('fr-FR'); }

  // ---------- Revanche (RG-019 : 6 secondes) ----------
  btnRematch.addEventListener('click', async () => {
    if (Date.now() > rematchDeadline) return;
    btnRematch.disabled = true;
    btnRematch.textContent = '⏳ Envoi…';
    const r = await api('api/v1/matches/' + MCH.id + '/rematch', { method: 'POST' });
    if (r.ok) {
      if (r.new_match_id) {
        toast(r.bot_accepted ? 'Zéphyr accepte la revanche !' : 'Revanche acceptée !', 'success');
        setTimeout(() => location.href = M.base + 'partie/' + r.new_match_id, 500);
        return;
      }
      rematchRequested = true;
      rematchStatus.innerHTML = 'Demande envoyée — en attente de la réponse de votre adversaire…';
    } else {
      toast(r.error || 'Revanche impossible', 'error');
      btnRematch.disabled = true;
    }
  });

  function startRematchCountdown() {
    rematchDeadline = Date.now() + MCH.rematchSeconds * 1000;
    const iv = setInterval(() => {
      const left = Math.ceil((rematchDeadline - Date.now()) / 1000);
      if (left <= 0) {
        clearInterval(iv);
        if (!rematchRequested) {
          btnRematch.disabled = true;
          btnRematch.textContent = '⌛ Revanche expirée';
        }
        rematchCount.textContent = '';
      } else {
        rematchCount.textContent = left + 's';
      }
    }, 250);
  }

  async function acceptRematch(id) {
    const r = await api('api/v1/rematches/' + id + '/accept', { method: 'POST' });
    if (r.ok) location.href = r.redirect;
    else toast(r.error || 'Impossible d\'accepter', 'error');
  }

  async function rejectRematch(id) {
    await api('api/v1/rematches/' + id + '/reject', { method: 'POST' });
    toast('Revanche refusée.');
  }

  // ---------- Polling temps réel ----------
  async function poll() {
    if (document.hidden) { schedule(1500); return; }
    const d = await api('api/v1/matches/' + MCH.id + '/state');
    if (d.ok) {
      if (JSON.stringify(d.state) !== JSON.stringify(lastState)) {
        lastState = d.state;
        render(d.state);
      }
      matchStatus = d.match.status;

      if (d.match.status === 'playing') {
        updateTurn(d.state, d.my_turn);
      } else if (endOverlay.classList.contains('hidden')) {
        finish(d.match.winner_id, d.match.result);
      }

      if (d.rematch && !d.rematch.i_am_requester && !rematchRequested) {
        showRematchPopup(d.rematch);
      } else if (d.rematch && d.rematch.i_am_requester && !rematchRequested) {
        rematchRequested = true;
        btnRematch.disabled = true;
        rematchStatus.innerHTML = 'Demande envoyée — en attente de la réponse…';
      }
    }
    schedule(1500);
  }

  function schedule(ms) {
    clearTimeout(pollTimer);
    pollTimer = setTimeout(poll, ms);
  }

  function showRematchPopup(r) {
    if (document.getElementById('rematch-popup')) return;
    const el = document.createElement('div');
    el.className = 'rematch-popup';
    el.id = 'rematch-popup';
    const left = Math.max(1, Math.ceil((new Date(r.expires_at.replace(' ', 'T')).getTime() - Date.now()) / 1000));
    el.innerHTML = `
      <div class="rematch-box">
        <div style="font-size:44px">⚔️</div>
        <h3>${escHtml(r.requester_name)} demande une revanche !</h3>
        <p>Même jeu, même file, même engagement.<br>La demande expire dans <b class="rematch-count">${left}s</b>.</p>
        <div class="rematch-actions">
          <button class="btn btn-primary" id="rm-accept">Accepter ⚔️</button>
          <button class="btn btn-danger" id="rm-reject">Refuser</button>
        </div>
      </div>`;
    document.body.appendChild(el);
    document.getElementById('rm-accept').addEventListener('click', () => acceptRematch(r.id));
    document.getElementById('rm-reject').addEventListener('click', async () => { await rejectRematch(r.id); el.remove(); });
    setTimeout(() => el.remove(), left * 1000 + 800);
  }

  // ---------- Init ----------
  buildBoard();
  if (!sessionStorage.getItem(MCH.vsKey)) {
    sessionStorage.setItem(MCH.vsKey, '1');
    setTimeout(() => vsOverlay.classList.add('hidden'), 2600);
  } else {
    vsOverlay.classList.add('hidden');
  }
  poll();
})();
