<?php
/** Arène Shi-Fu-Mi — trois coups, compte à rebours et révélation simultanée. */
$extraMatchConfig = [
    'chooseSeconds' => (int)config('gameplay.shifumi_seconds', 15),
];
$labels = ['rock' => 'Pierre', 'paper' => 'Papier', 'scissors' => 'Ciseaux'];
$icons  = ['rock' => '🪨', 'paper' => '📄', 'scissors' => '✂️'];
?>
<div class="sfm-arena" id="board">
  <div class="sfm-hands">
    <div class="sfm-hand" id="sfm-hand-mine">
      <div class="sfm-hand-label">Votre coup</div>
      <div class="sfm-glyph" id="sfm-glyph-mine">❔</div>
      <div class="sfm-hand-name" id="sfm-name-mine">—</div>
    </div>
    <div class="sfm-flash" id="sfm-flash">VS</div>
    <div class="sfm-hand" id="sfm-hand-theirs">
      <div class="sfm-hand-label">Adversaire</div>
      <div class="sfm-glyph" id="sfm-glyph-theirs">❔</div>
      <div class="sfm-hand-name" id="sfm-name-theirs">Masqué</div>
    </div>
  </div>

  <div class="sfm-choices" id="sfm-choices">
    <?php foreach ($labels as $key => $label): ?>
      <button type="button" class="sfm-choice" data-choice="<?= e($key) ?>" aria-label="<?= e($label) ?>">
        <span class="sfm-choice-icon"><?= $icons[$key] ?></span>
        <span class="sfm-choice-name"><?= e($label) ?></span>
      </button>
    <?php endforeach; ?>
  </div>

  <div class="sfm-status" id="sfm-status"></div>
</div>
