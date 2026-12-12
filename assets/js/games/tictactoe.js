/* MAKASI — Tik Tak Toe : grille 3×3, alternance des tours, alignement gagnant (module de vue pour match-core.js) */
(function () {
  'use strict';
  const MCH = window.MATCH;
  const gridEl = document.getElementById('ttt-grid');
  const turnText = document.getElementById('turn-text');

  function render(state) {
    if (!state || !state.board) return;
    const win = new Set((state.win_cells || []).map(c => c.row + '-' + c.col));
    const last = state.last_move;
    for (const cell of gridEl.children) {
      const r = +cell.dataset.row, c = +cell.dataset.col;
      const v = state.board[r][c];
      cell.className = 'ttt-cell'
        + (v ? ' taken p' + v : '')
        + (win.has(r + '-' + c) ? ' win-cell' : '')
        + (last && last.row === r && last.col === c && !win.size ? ' just-played' : '');
      cell.innerHTML = v === 1 ? '<span class="ttt-mark mark-x">✕</span>'
        : v === 2 ? '<span class="ttt-mark mark-o">◯</span>' : '';
    }
  }

  function updateTurn(state, myTurn) {
    if (core.matchStatus !== 'playing' || !state) return;
    if (state.winner !== null) return;
    const meX = MCH.mySeat === 1;
    if (myTurn) {
      turnText.innerHTML = (meX ? '✕ <b>À vous de jouer</b>' : '◯ <b>À vous de jouer</b>')
        + ' — sélectionnez une case libre';
    } else {
      turnText.innerHTML = '⏳ Tour de l\'adversaire…';
    }
    gridEl.classList.toggle('my-turn', myTurn && state.winner === null);
  }

  function timerLeft(state) {
    const started = state.turn_started_at || Math.floor(Date.now() / 1000);
    return MCH.turnSeconds - (Math.floor(Date.now() / 1000) - started);
  }

  let core = null;
  gridEl.addEventListener('click', (ev) => {
    const cell = ev.target.closest('.ttt-cell');
    if (!cell) return;
    core.play({ row: +cell.dataset.row, col: +cell.dataset.col });
  });

  initMatchUI({
    render,
    updateTurn,
    timerLeft,
    isMyTurn: (state) => !!state && state.winner === null && state.turn === MCH.mySeat,
    onFinish: () => gridEl.classList.remove('my-turn'),
    bind: (c) => { core = c; }
  });
})();
