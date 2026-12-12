<?php $title = 'Partie #' . $match['id'];
$userSeat = 0;
foreach ($players as $_p) { if ((int)$_p['user_id'] === (int)$user['id']) { $userSeat = (int)$_p['seat']; break; } }
?>
<div class="vs-banner mb-2">
  <div class="vs-duel">
    <?php foreach ($players as $p): ?>
      <div class="fighter">
        <?= avatar_html(['username' => $p['username'], 'avatar' => $p['avatar']], 62) ?>
        <span class="name"><?= e($p['username']) ?></span>
        <small>Niveau <?= (int)($p['current_level'] ?? 0) ?></small>
      </div>
      <?php if ((int)$p['seat'] === 1): ?><div class="vs-text">VS</div><?php endif; ?>
    <?php endforeach; ?>
  </div>
  <div class="tiny muted mt-1"><?= e($game['name']) ?> · File <?= e($queue['name']) ?> · Partie #<?= (int)$match['id'] ?></div>
</div>

<div class="arena-grid">
  <div>
    <div class="turn-indicator" id="turn-indicator">
      <span class="dot"></span>
      <span id="turn-text">Chargement…</span>
      <span class="turn-timer" id="turn-timer"></span>
    </div>

    <div class="board-zone">
<?php
$boardSlug = preg_replace('/[^a-z0-9_]/', '', (string)$game['module_path']);
$extraMatchConfig = [];
$boardFile = __DIR__.'/boards/'.($boardSlug !== '' ? $boardSlug : 'puissance4').'.php';
if (is_file($boardFile)) {
    include $boardFile;
} else {
    echo '<div class="p4-board" id="board"></div>';
}
$extraMatchConfig = is_array($extraMatchConfig ?? null) ? $extraMatchConfig : [];
?>
      <div class="game-overlay overlay-vs" id="vs-overlay">
        <div class="vs-animation">
          <div style="font-size:64px;margin-bottom:10px">⚔️</div>
          <div style="font-family:var(--font-display);font-size:30px;font-weight:800">La confrontation commence<span class="dots"></span></div>
          <div class="muted mt-1"><?= e($game['name']) ?> — file <?= e($queue['name']) ?></div>
        </div>
      </div>
      <div class="game-overlay overlay-end hidden" id="end-overlay">
        <div class="end-card">
          <div class="big-emoji" id="end-emoji">🏆</div>
          <h2 id="end-title">Victoire !</h2>
          <div class="end-sub" id="end-sub"></div>
          <div class="end-rewards" id="end-rewards"></div>
          <div class="end-actions">
            <button class="btn btn-primary" id="btn-rematch">🔁 REVANCHE <span class="rematch-count" id="rematch-count"></span></button>
            <a class="btn btn-ghost" href="<?= url('accueil') ?>">Accueil</a>
          </div>
          <div class="tiny muted mt-2" id="rematch-status"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="game-side">
    <div class="stake-box">
      <div class="row"><span class="muted">Votre engagement</span><b><?= coins((int)($players[0]['entry_amount'] ?? 0)) ?> 🪙</b></div>
      <div class="row"><span class="muted">Engagement adverse</span><b><?= coins((int)($players[1]['entry_amount'] ?? 0)) ?> 🪙</b></div>
      <div class="row total"><span class="muted">Récompense totale</span><b><?= coins((int)$match['total_reward']) ?> 🪙</b></div>
    </div>

    <div class="card">
      <div class="card-title">Participants</div>
      <?php foreach ($players as $p): ?>
        <div class="history-item" style="padding:9px 6px">
          <?= avatar_html(['username' => $p['username'], 'avatar' => $p['avatar']], 36) ?>
          <div class="h-main">
            <div class="h-title" style="font-size:13px"><?= e($p['username']) ?><?= (int)$p['user_id'] === (int)$user['id'] ? ' <span class="tiny violet">(vous)</span>' : '' ?></div>
            <div class="h-sub">Niveau <?= (int)($p['current_level'] ?? 0) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="card-title">Partie</div>
      <p class="tiny muted" style="line-height:1.8">
        Les actions sont validées par le serveur. Un chronomètre de
        <?= (int)config('gameplay.turn_seconds') ?> s est appliqué à chaque tour ;
        après <?= (int)config('gameplay.turn_timeouts_forfeit') ?> dépassements, la partie est perdue par forfait.
      </p>
      <button class="btn btn-danger btn-sm btn-block mt-2" id="btn-abandon">🏳️ Abandonner la partie</button>
    </div>
  </div>
</div>

<?php ob_start(); ?>
<script>
window.MATCH = {
  id: <?= (int)$match['id'] ?>,
  mySeat: <?= $userSeat ?>,
  myUserId: <?= (int)$user['id'] ?>,
  entryAmount: <?= (int)($players[0]['entry_amount'] ?? 0) ?>,
  turnSeconds: <?= (int)config('gameplay.turn_seconds') ?>,
  rematchSeconds: <?= (int)$rematchSeconds ?>,
  isBot: <?= $match['is_bot'] ? 'true' : 'false' ?>,
  vsKey: 'makasi_vs_<?= (int)$match['id'] ?>'
};
Object.assign(window.MATCH, <?= json_encode($extraMatchConfig, JSON_UNESCAPED_UNICODE) ?>);
</script>
<script src="<?= asset('js/match-core.js') ?>"></script>
<script src="<?= asset('js/games/'.e($boardSlug !== '' ? $boardSlug : 'puissance4').'.js') ?>"></script>
<?php $scripts = ob_get_clean(); ?>
