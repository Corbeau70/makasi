<?php $title = $game['name']; ?>
<div class="page-head">
  <div>
    <a class="link-btn tiny" href="<?= url('accueil') ?>">← Retour à l'accueil</a>
    <h1 style="margin-top:8px"><?= e($game['name']) ?></h1>
    <p><?= e($game['description']) ?></p>
  </div>
  <div class="card" style="padding:14px 20px">
    <div class="game-meta" style="font-size:13px">
      <span><?php echo icon('target') ?> <?= e($game['category']) ?></span>
      <span><?php echo icon('users') ?> <?= (int)$game['min_players'] ?>–<?= (int)$game['max_players'] ?> joueurs</span>
      <span><?php echo icon('clock') ?> ~<?= (int)$game['average_duration'] ?> min</span>
    </div>
  </div>
</div>

<?php if ($activeMatch): ?>
  <div class="flash flash-info"><?php echo icon('gamepad') ?> Une partie est déjà en cours — <a href="<?= url('partie/'.$activeMatch['id']) ?>" style="text-decoration:underline;font-weight:700">y retourner</a></div>
<?php elseif ($activeEntry): ?>
  <div class="flash flash-info"><?php echo icon('clock') ?> Vous êtes déjà en recherche (file <?= e($activeEntry['queue_name']) ?>) — <a href="<?= url('salle-attente') ?>" style="text-decoration:underline;font-weight:700">salle d'attente</a></div>
<?php endif; ?>

<div class="dash-grid">
  <div>
    <div class="section-title" style="margin-top:0">Files d'attente disponibles</div>
    <p class="tiny muted mb-2">Chaque file impose un engagement fixe en Coins. Les files verrouillées restent visibles : elles montrent votre objectif de progression.</p>
    <div class="queues-grid">
      <?php foreach ($queues as $q):
        $unlocked = (int)$user['current_level'] >= (int)$q['min_level'];
        $enough = (int)$user['balance_available'] >= (int)$q['entry_amount'];
        $tier = (int)$q['min_level'] >= 72 ? 'tier-high' : ((int)$q['min_level'] >= 13 ? 'tier-mid' : 'tier-low'); ?>
        <div class="queue-card <?= $unlocked ? '' : 'locked' ?>">
          <?php if (!$unlocked): ?><div class="lock-overlay"><?php echo icon('lock') ?></div><?php endif; ?>
          <div class="rank <?= $tier ?>"><?= e($q['name']) ?></div>
          <h4>File <?= e($q['name']) ?></h4>
          <div class="amount"><?= coins((int)$q['entry_amount']) ?><small>Coins engagés</small></div>
          <div class="req">Niveau minimum : <?= (int)$q['min_level'] ?></div>
          <?php if ($unlocked && $enough): ?>
            <button class="btn btn-primary btn-sm btn-block btn-join" data-queue="<?= (int)$q['id'] ?>">REJOINDRE</button>
          <?php elseif ($unlocked): ?>
            <button class="btn btn-ghost btn-sm btn-block" disabled style="cursor:not-allowed">Coins insuffisants</button>
            <a class="link-btn tiny center" style="display:block;margin-top:8px" href="<?= url('boutique') ?>">Acheter des Coins →</a>
          <?php else: ?>
            <button class="btn btn-ghost btn-sm btn-block" disabled style="cursor:not-allowed"><?php echo icon('lock') ?> Niveau <?= (int)$q['min_level'] ?> requis</button>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="section-title">Règles du jeu</div>
    <div class="card" style="line-height:1.9;font-size:14px;color:var(--muted)">
      <?= nl2br(e($game['rules'])) ?>
    </div>
  </div>

  <div class="side-stack">
    <div class="card">
      <div class="card-title">Votre situation</div>
      <div style="display:grid;gap:10px;font-size:13.5px">
        <div style="display:flex;justify-content:space-between"><span class="muted">Niveau</span><b><?= (int)$user['current_level'] ?></b></div>
        <div style="display:flex;justify-content:space-between"><span class="muted">Solde disponible</span><b class="gold"><?= coins((int)$user['balance_available']) ?> 🪙</b></div>
        <div style="display:flex;justify-content:space-between"><span class="muted">Réservés</span><b><?= coins((int)$user['balance_reserved']) ?> 🪙</b></div>
      </div>
    </div>
    <div class="card">
      <div class="card-title">Autres jeux</div>
      <?php foreach ($others as $o): ?>
        <div class="history-item" style="padding:9px 8px">
          <img src="<?= asset($o['image']) ?>" alt="" style="width:46px;height:34px;object-fit:cover;border-radius:8px">
          <div class="h-main"><div class="h-title" style="font-size:13px"><?= e($o['name']) ?></div></div>
          <a class="link-btn tiny" href="<?= url('jeu/'.$o['slug']) ?>">Ouvrir →</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php ob_start(); ?>
<script>
document.querySelectorAll('.btn-join').forEach(btn => {
  btn.addEventListener('click', async () => {
    btn.disabled = true;
    btn.textContent = 'Vérification…';
    const r = await api('api/v1/queues/' + btn.dataset.queue + '/join', { method: 'POST' });
    if (r.ok) {
      location.href = r.redirect;
    } else {
      toast(r.error || 'Impossible de rejoindre la file.', 'error');
      btn.disabled = false;
      btn.textContent = 'REJOINDRE';
    }
  });
});
</script>
<?php $scripts = ob_get_clean(); ?>
