/* MAKASI — Puissance 4 : plateau 7×6 (module de vue pour match-core.js) */
(function () {
  'use strict';
  const MCH = window.MATCH;
  const COLS = 7, ROWS = 6;
  const boardEl = document.getElementById('board');
  const turnText = document.getElementById('turn-text');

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
      col.addEventListener('click', () => core.play({ column: c }));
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
    if (core.matchStatus !== 'playing' || !state) return;
    if (myTurn) {
      turnText.innerHTML = '🟣 <b>À vous de jouer</b> — choisissez une colonne';
    } else {
      turnText.innerHTML = '⏳ Tour de l\'adversaire…';
    }
    boardEl.querySelectorAll('.p4-col').forEach(c => c.classList.toggle('disabled', !myTurn || core.busy));
  }

  function timerLeft(state) {
    const started = state.turn_started_at || Math.floor(Date.now() / 1000);
    return MCH.turnSeconds - (Math.floor(Date.now() / 1000) - started);
  }

  let core = null;
  buildBoard();
  initMatchUI({
    render,
    updateTurn,
    timerLeft,
    isMyTurn: (state) => state && (state.winner === null || state.winner === undefined) && state.turn === MCH.mySeat,
    onFinish: () => boardEl.querySelectorAll('.p4-col').forEach(c => c.classList.add('disabled')),
    bind: (c) => { core = c; }
  });
})();
