<?php
/** Grille Tik Tak Toe 3 × 3 — X pour le siège 1, O pour le siège 2. */
$extraMatchConfig = [];
?>
<div class="ttt-wrap" id="board">
  <div class="ttt-board" id="ttt-grid" role="grid" aria-label="Grille de morpion">
    <?php for ($r = 0; $r < 3; $r++): for ($c = 0; $c < 3; $c++): ?>
      <button type="button" class="ttt-cell" data-row="<?= $r ?>" data-col="<?= $c ?>"
              aria-label="Case <?= $r + 1 ?>-<?= $c + 1 ?>"></button>
    <?php endfor; endfor; ?>
  </div>
  <div class="ttt-legend">
    <span class="ttt-sym sym-x">X</span> joueur 1
    <span class="ttt-sep">·</span>
    <span class="ttt-sym sym-o">O</span> joueur 2
  </div>
</div>
