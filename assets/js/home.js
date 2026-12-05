/**
 * MAKASI — Page d'accueil : filtre des jeux populaires.
 */
(function () {
  const input = document.getElementById('game-search');
  const grid = document.getElementById('games-grid');
  if (!input || !grid) return;
  const noResult = document.getElementById('no-result');

  input.addEventListener('input', () => {
    const q = input.value.trim().toLowerCase();
    let visible = 0;
    grid.querySelectorAll('.game-card').forEach(c => {
      const match = !q || (c.dataset.name || '').includes(q);
      c.style.display = match ? '' : 'none';
      if (match) visible++;
    });
    noResult && noResult.classList.toggle('hidden', visible > 0 || !q);
  });
})();
