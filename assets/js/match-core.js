/* MAKASI — Cœur d'arène partagé : polling temps réel, chrono, fin de partie, revanche.
   Chaque jeu fournit une vue : { render, updateTurn, timerLeft, isMyTurn, bind?, onFinish?, endSummary? }. */
(function () {
  'use strict';
  const M = window.MAKASI, MCH = window.MATCH;
  const turnText = document.getElementById('turn-text');
  const turnTimer = document.getElementById('turn-timer');
  const vsOverlay = document.getElementById('vs-overlay');
  const endOverlay = document.getElementById('end-overlay');
  const btnRematch = document.getElementById('btn-rematch');
  const rematchCount = document.getElementById('rematch-count');
  const rematchStatus = document.getElementById('rematch-status');

  const core = {
    view: null,
    lastState: null,
    matchStatus: 'playing',
    busy: false,
    rematchRequested: false,
    rematchDeadline: 0,
    pollTimer: null
  };

  function fmt(n) { return Number(n).toLocaleString('fr-FR'); }

  // ---------- Chronomètre ----------
  function tickTurnTimer() {
    if (core.matchStatus !== 'playing' || !core.lastState || !core.view.timerLeft) { return; }
    const left = core.view.timerLeft(core.lastState);
    if (left === null || left === undefined) { turnTimer.textContent = ''; return; }
    const s = Math.max(0, Math.ceil(left));
    turnTimer.textContent = s > 0 ? s + 's' : '';
    turnTimer.style.color = s <= 10 ? 'var(--red)' : 'var(--gold)';
  }
  setInterval(tickTurnTimer, 500);

  // ---------- Actions ----------
  core.play = async function (action) {
    if (core.busy || core.matchStatus !== 'playing') return;
    core.busy = true;
    core.view.updateTurn(core.lastState, false);
    const r = await api('api/v1/matches/' + MCH.id + '/action', { method: 'POST', body: action });
    if (r.ok) {
      core.lastState = r.state;
      core.view.render(r.state);
      if (r.status === 'finished') {
        finish(r.winner_id, r.result);
      } else {
        core.busy = false;
        core.view.updateTurn(core.lastState, core.view.isMyTurn(core.lastState));
        schedule(1500);
      }
    } else {
      toast(r.error || 'Action refusée', 'error');
      core.busy = false;
      core.view.updateTurn(core.lastState, core.view.isMyTurn(core.lastState));
    }
  };

  // ---------- Fin de partie ----------
  function finish(winnerId, result) {
    core.matchStatus = 'finished';
    core.busy = false;
    turnTimer.textContent = '';
    turnText.innerHTML = '🏁 Partie terminée';

    const draw = winnerId === null || winnerId === 0;
    window.__iWon = !draw && winnerId === MCH.myUserId;
    const emoji = document.getElementById('end-emoji');
    const title = document.getElementById('end-title');
    if (draw) { emoji.textContent = '🤝'; title.textContent = 'Match nul'; }
    else if (window.__iWon) { emoji.textContent = '🏆'; title.textContent = 'Victoire !'; }
    else { emoji.textContent = '💀'; title.textContent = 'Défaite'; }

    const sub = core.view.endSummary && core.lastState ? core.view.endSummary(core.lastState, winnerId, result) : '';
    document.getElementById('end-sub').innerHTML = sub;

    const entry = MCH.entryAmount;
    document.getElementById('end-rewards').innerHTML = draw
      ? `<div class="end-pill"><b class="green">+${fmt(entry)} 🪙</b>Engagement remboursé</div>
         <div class="end-pill"><b>+3 XP</b>Expérience</div>`
      : (window.__iWon
        ? `<div class="end-pill"><b class="gold">+${fmt(entry * 2)} 🪙</b>Récompense</div>
           <div class="end-pill"><b>+5 XP</b>Expérience</div>`
        : `<div class="end-pill"><b class="red">-${fmt(entry)} 🪙</b>Engagement perdu</div>
           <div class="end-pill"><b>+1 XP</b>Expérience</div>`);

    if (core.view.onFinish) core.view.onFinish(core.lastState, winnerId, result);
    endOverlay.classList.remove('hidden');
    startRematchCountdown();
    refreshTopbar();
  }

  // ---------- Revanche (RG-019 : 6 secondes) ----------
  btnRematch.addEventListener('click', async () => {
    if (Date.now() > core.rematchDeadline) return;
    btnRematch.disabled = true;
    btnRematch.textContent = '⏳ Envoi…';
    const r = await api('api/v1/matches/' + MCH.id + '/rematch', { method: 'POST' });
    if (r.ok) {
      if (r.new_match_id) {
        toast(r.bot_accepted ? 'Zéphyr accepte la revanche !' : 'Revanche acceptée !', 'success');
        setTimeout(() => location.href = M.base + 'partie/' + r.new_match_id, 500);
        return;
      }
      core.rematchRequested = true;
      rematchStatus.innerHTML = 'Demande envoyée — en attente de la réponse de votre adversaire…';
    } else {
      toast(r.error || 'Revanche impossible', 'error');
      btnRematch.disabled = true;
    }
  });

  function startRematchCountdown() {
    core.rematchDeadline = Date.now() + MCH.rematchSeconds * 1000;
    const iv = setInterval(() => {
      const left = Math.ceil((core.rematchDeadline - Date.now()) / 1000);
      if (left <= 0) {
        clearInterval(iv);
        if (!core.rematchRequested) {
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

  // ---------- Polling temps réel ----------
  async function poll() {
    if (document.hidden) { schedule(1500); return; }
    const d = await api('api/v1/matches/' + MCH.id + '/state');
    if (d.ok) {
      if (JSON.stringify(d.state) !== JSON.stringify(core.lastState)) {
        core.lastState = d.state;
        core.view.render(d.state);
      }
      core.matchStatus = d.match.status;

      if (d.match.status === 'playing') {
        core.view.updateTurn(d.state, d.my_turn);
      } else if (endOverlay.classList.contains('hidden')) {
        finish(d.match.winner_id, d.match.result);
      }

      if (d.rematch && !d.rematch.i_am_requester && !core.rematchRequested) {
        showRematchPopup(d.rematch);
      } else if (d.rematch && d.rematch.i_am_requester && !core.rematchRequested) {
        core.rematchRequested = true;
        btnRematch.disabled = true;
        rematchStatus.innerHTML = 'Demande envoyée — en attente de la réponse…';
      }
    }
    schedule(1500);
  }

  function schedule(ms) {
    clearTimeout(core.pollTimer);
    core.pollTimer = setTimeout(poll, ms);
  }

  // ---------- Init ----------
  window.initMatchUI = function (view) {
    core.view = view;

    const btnAbandon = document.getElementById('btn-abandon');
    if (btnAbandon) {
      btnAbandon.addEventListener('click', async function () {
        if (!confirm('Confirmer l\'abandon ? Votre adversaire remportera la partie.')) return;
        this.disabled = true;
        const r = await api('api/v1/matches/' + MCH.id + '/abandon', { method: 'POST' });
        if (r.ok) {
          core.matchStatus = 'finished';
          finish(r.winner_id, 'forfeit');
        } else toast(r.error || 'Erreur', 'error');
      });
    }

    if (view.bind) view.bind(core);

    if (!sessionStorage.getItem(MCH.vsKey)) {
      sessionStorage.setItem(MCH.vsKey, '1');
      setTimeout(() => vsOverlay.classList.add('hidden'), 2600);
    } else {
      vsOverlay.classList.add('hidden');
    }
    poll();
  };
})();
