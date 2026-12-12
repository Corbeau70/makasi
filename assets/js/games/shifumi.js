/* MAKASI — Shi-Fu-Mi : sélection simultanée, compte à rebours, révélation (module de vue pour match-core.js) */
(function () {
  'use strict';
  const MCH = window.MATCH;
  const boardEl = document.getElementById('board');
  const turnText = document.getElementById('turn-text');
  const choicesEl = document.getElementById('sfm-choices');
  const statusEl = document.getElementById('sfm-status');
  const flashEl = document.getElementById('sfm-flash');
  const LABELS = { rock: 'Pierre 🪨', paper: 'Papier 📄', scissors: 'Ciseaux ✂️' };
  const GLYPHS = { rock: '🪨', paper: '📄', scissors: '✂️' };

  function render(state) {
    if (!state) return;
    const mine = state.choices ? state.choices[String(MCH.mySeat)] : null;
    const oppSeat = MCH.mySeat === 1 ? '2' : '1';
    const theirs = state.choices ? state.choices[oppSeat] : null;
    const revealed = state.phase === 'revealed' || state.winner !== null;

    const mineGlyph = document.getElementById('sfm-glyph-mine');
    const mineName = document.getElementById('sfm-name-mine');
    const theirsGlyph = document.getElementById('sfm-glyph-theirs');
    const theirsName = document.getElementById('sfm-name-theirs');

    mineGlyph.textContent = mine ? GLYPHS[mine] : '❔';
    mineName.textContent = mine ? LABELS[mine] : '—';
    mineGlyph.classList.toggle('locked', !!mine);
    mineGlyph.classList.toggle('pop', !!mine);

    if (revealed && theirs) {
      theirsGlyph.textContent = GLYPHS[theirs];
      theirsName.textContent = LABELS[theirs];
      theirsGlyph.classList.remove('mystery');
      theirsGlyph.classList.add('pop');
      const theirHand = document.getElementById('sfm-hand-theirs');
      const myHand = document.getElementById('sfm-hand-mine');
      if (state.winner === 0) {
        myHand.classList.add('draw-hand');
        theirHand.classList.add('draw-hand');
        flashEl.textContent = 'ÉGALITÉ';
        flashEl.classList.add('flash-draw');
      } else if (state.winner === MCH.mySeat) {
        theirHand.classList.add('loser-hand');
        flashEl.textContent = 'GAGNÉ !';
        flashEl.classList.add('flash-win');
      } else {
        myHand.classList.add('loser-hand');
        flashEl.textContent = 'PERDU…';
        flashEl.classList.add('flash-lose');
      }
    }

    choicesEl.querySelectorAll('.sfm-choice').forEach(btn => {
      btn.classList.toggle('selected', btn.dataset.choice === mine);
      btn.classList.toggle('disabled', !!mine || revealed);
    });

    if (state.winner === null) {
      if (mine) {
        statusEl.innerHTML = '🔒 Coup verrouillé — en attente de votre adversaire…';
      } else {
        statusEl.innerHTML = '👉 Choisissez votre coup avant la fin du délai';
      }
    } else {
      statusEl.innerHTML = '';
    }
  }

  function updateTurn(state, myTurn) {
    if (core.matchStatus !== 'playing' || !state) return;
    if (state.winner !== null) return;
    if (state.choices && state.choices[String(MCH.mySeat)]) {
      turnText.innerHTML = '🔒 Coup enregistré — révélation imminente';
    } else if (myTurn) {
      turnText.innerHTML = '✊ <b>À vous de jouer</b> — Pierre, Papier ou Ciseaux ?';
    } else {
      turnText.innerHTML = '⏳ Votre adversaire choisit son coup…';
    }
  }

  function timerLeft(state) {
    if (state.winner !== null || state.phase !== 'choosing') return null;
    const started = state.round_started_at || Math.floor(Date.now() / 1000);
    return (MCH.chooseSeconds || 15) - (Math.floor(Date.now() / 1000) - started);
  }

  function endSummary(state, winnerId, result) {
    if (result === 'forfeit') {
      return '⌛ Un joueur n\'a pas choisi à temps : victoire par forfait.';
    }
    const mine = state.choices ? state.choices[String(MCH.mySeat)] : null;
    const oppSeat = MCH.mySeat === 1 ? '2' : '1';
    const theirs = state.choices ? state.choices[oppSeat] : null;
    if (!mine || !theirs) return '';
    if (winnerId === null || winnerId === 0) {
      return `${LABELS[mine]} contre ${LABELS[theirs]} — même coup, égalité !`;
    }
    return winnerId === MCH.myUserId
      ? `${LABELS[mine]} bat ${LABELS[theirs]} !`
      : `${LABELS[theirs]} bat ${LABELS[mine]}.`;
  }

  let core = null;
  choicesEl.querySelectorAll('.sfm-choice').forEach(btn => {
    btn.addEventListener('click', () => core.play({ choice: btn.dataset.choice }));
  });

  initMatchUI({
    render,
    updateTurn,
    timerLeft,
    isMyTurn: (state) => !!state && state.winner === null && state.phase === 'choosing'
      && (!state.choices || !state.choices[String(MCH.mySeat)]),
    endSummary,
    onFinish: () => choicesEl.querySelectorAll('.sfm-choice').forEach(b => b.classList.add('disabled')),
    bind: (c) => { core = c; }
  });
})();
