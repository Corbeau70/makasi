<?php $title = 'Accueil'; ?>
<div class="page-head">
  <div>
    <h1>Salut <?= e($user['username']) ?> 👋</h1>
    <p>Prêt pour une nouvelle confrontation ? Choisissez un jeu et rejoignez une file.</p>
  </div>
  <form class="search-bar" onsubmit="return false;">
    <input type="search" id="game-search" placeholder="Rechercher un jeu…" autocomplete="off">
  </form>
</div>

<?php if ($activeMatch): ?>
  <div class="flash flash-info">⚔️ Vous avez une partie en cours — <a href="<?= url('partie/'.$activeMatch['id']) ?>" style="text-decoration:underline;font-weight:700">revenir dans l'arène</a></div>
<?php elseif ($activeEntry): ?>
  <div class="flash flash-info">⏳ Recherche d'adversaire en cours (file <?= e($activeEntry['queue_name']) ?>) — <a href="<?= url('salle-attente') ?>" style="text-decoration:underline;font-weight:700">ouvrir la salle d'attente</a></div>
<?php endif; ?>

<div class="dash-grid">
  <div>
    <div class="section-title" style="margin-top:0">Catalogue des jeux</div>
    <div class="games-grid" id="games-grid">
      <?php foreach ($games as $g): ?>
        <article class="game-card" data-name="<?= e(mb_strtolower($g['name'])) ?>">
          <div class="game-visual">
            <img src="<?= asset($g['image']) ?>" alt="<?= e($g['name']) ?>">
            <span class="badge live">● Disponible</span>
          </div>
          <div class="game-body">
            <h3><?= e($g['name']) ?></h3>
            <p><?= e($g['description']) ?></p>
            <div class="game-meta"><span>🎯 <?= e($g['category']) ?></span><span>👥 2 joueurs</span><span>⏱ ~<?= (int)$g['average_duration'] ?> min</span></div>
          </div>
          <a class="btn btn-primary" href="<?= url('jeu/'.$g['slug']) ?>">Jouer maintenant</a>
        </article>
      <?php endforeach; ?>
      <?php foreach ($soon as $g): ?>
        <article class="game-card soon" data-name="<?= e(mb_strtolower($g['name'])) ?>">
          <div class="game-visual"><img src="<?= asset($g['image']) ?>" alt=""><span class="badge">Bientôt</span></div>
          <div class="game-body"><h3><?= e($g['name']) ?></h3><p><?= e($g['description']) ?></p></div>
          <span class="btn btn-ghost" style="cursor:default">En préparation</span>
        </article>
      <?php endforeach; ?>
      <div class="empty-state hidden" id="no-result" style="grid-column:1/-1"><div class="es-ico">🔍</div>Aucun jeu ne correspond à votre recherche.</div>
    </div>

    <div class="section-title">Dernières confrontations</div>
    <div class="card" style="padding:10px">
      <?php if (!$history): ?>
        <div class="empty-state"><div class="es-ico">🎮</div>Aucune partie pour l'instant.<br><span class="tiny">Rejoignez une file d'attente pour lancer votre première confrontation !</span></div>
      <?php else: foreach ($history as $h): ?>
        <div class="history-item">
          <?= avatar_html(['username' => $h['opponent'] ?? '—', 'avatar' => $h['opponent_avatar'] ?? 'v1'], 38) ?>
          <div class="h-main">
            <div class="h-title">vs <?= e($h['opponent'] ?? 'Adversaire') ?> · <?= e($h['game_name']) ?></div>
            <div class="h-sub">File <?= e($h['queue_name']) ?> · <?= e(time_ago($h['finished_at'] ?? $h['created_at'])) ?> · <?= e($h['my_result'] ? ['win' => 'Victoire', 'loss' => 'Défaite', 'draw' => 'Match nul'][$h['my_result']] : 'En cours') ?></div>
          </div>
          <div class="h-right <?= 'res-'.e($h['my_result'] ?? 'draw') ?>">
            <?php if ($h['my_result'] === 'win'): ?>+<?= coins((int)$h['entry_amount'] * 2) ?> 🪙
            <?php elseif ($h['my_result'] === 'loss'): ?>-<?= coins((int)$h['entry_amount']) ?> 🪙
            <?php elseif ($h['my_result'] === 'draw'): ?>±<?= coins((int)$h['entry_amount']) ?> 🪙
            <?php else: ?>•••<?php endif; ?>
            <div class="tiny muted">+<?= (int)$h['xp_earned'] ?> XP</div>
          </div>
        </div>
      <?php endforeach; endif; ?>
      <div class="center mt-1"><a class="link-btn" href="<?= url('profil') ?>">Voir tout l'historique →</a></div>
    </div>
  </div>

  <div class="side-stack">
    <div class="balance-card">
      <div class="lbl">Solde disponible</div>
      <div class="val"><?= coins((int)$user['balance_available']) ?> <small style="font-size:15px">Coins</small></div>
      <?php if ((int)$user['balance_reserved'] > 0): ?>
        <div class="sub">⟳ <?= coins((int)$user['balance_reserved']) ?> Coins réservés</div>
      <?php endif; ?>
      <div class="mt-2" style="display:flex;gap:10px">
        <a class="btn btn-gold btn-sm" href="<?= url('boutique') ?>">＋ Acheter des Coins</a>
      </div>
    </div>

    <div class="card">
      <div class="card-title">Progression</div>
      <div style="display:flex;align-items:center;gap:14px">
        <span class="lvl-badge" style="width:52px;height:52px;font-size:19px"><?= (int)$user['current_level'] ?></span>
        <div style="flex:1">
          <div style="font-size:13px;margin-bottom:7px"><b>Niveau <?= (int)$user['current_level'] ?></b> — <?= $inLevel ?>/<?= $need ?> XP</div>
          <div class="xp-bar" style="width:100%"><div class="xp-fill" style="width:<?= $pct ?>%"></div></div>
        </div>
      </div>
      <div class="tiny muted mt-2">Victoire +5 XP · Nul +3 XP · Défaite +1 XP</div>
      <a class="btn btn-ghost btn-sm btn-block mt-2" href="<?= url('classement') ?>">🏆 Voir le classement</a>
    </div>

    <div class="card">
      <div class="card-title">Espace social</div>
      <p class="tiny muted" style="line-height:1.7">Ajoutez des amis, discutez et invitez-les en duel direct avec le même engagement que les files d'attente.</p>
      <a class="btn btn-primary btn-sm btn-block mt-2" href="<?= url('social') ?>">👥 Ouvrir l'espace social</a>
    </div>
  </div>
</div>
<?php ob_start(); ?>
<script>
const input = document.getElementById('game-search');
input.addEventListener('input', () => {
  const q = input.value.trim().toLowerCase();
  let visible = 0;
  document.querySelectorAll('#games-grid .game-card').forEach(c => {
    const match = !q || c.dataset.name.includes(q);
    c.style.display = match ? '' : 'none';
    if (match) visible++;
  });
  document.getElementById('no-result').classList.toggle('hidden', visible > 0 || !q);
});
</script>
<?php $scripts = ob_get_clean(); ?>
