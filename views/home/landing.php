<section class="hero">
  <h1>Jouez. Progressez.<br><span class="grad">Dominez l'arène.</span></h1>
  <p class="lead">MAKASI est l'arène en ligne des jeux de société : affrontez des adversaires de votre niveau en temps réel, engagez vos Coins, grimpez les rangs de la file F à la file S et gravissez les saisons.</p>
  <div class="hero-actions">
    <a class="btn btn-primary btn-lg" href="<?= url('inscription') ?>">Créer mon compte gratuitement</a>
    <a class="btn btn-ghost btn-lg" href="<?= url('connexion') ?>">J'ai déjà un compte</a>
  </div>
  <div class="hero-stats">
    <div class="hero-stat"><b><?= coins($playersCount) ?>+</b><span>Joueurs</span></div>
    <div class="hero-stat"><b><?= coins($matchesCount) ?></b><span>Parties jouées</span></div>
    <div class="hero-stat"><b>7</b><span>Files d'attente</span></div>
    <div class="hero-stat"><b>25 j</b><span>Par saison</span></div>
  </div>
</section>

<div class="section-title">Jeux disponibles</div>
<div class="games-grid">
  <?php foreach ($games as $g): ?>
    <article class="game-card">
      <div class="game-visual">
        <img src="<?= asset($g['image']) ?>" alt="<?= e($g['name']) ?>">
        <span class="badge live">● Disponible</span>
      </div>
      <div class="game-body">
        <h3><?= e($g['name']) ?></h3>
        <p><?= e($g['description']) ?></p>
        <div class="game-meta"><span><?php echo icon('target') ?> <?= e($g['category']) ?></span><span><?php echo icon('users') ?> <?= (int)$g['min_players'] ?>–<?= (int)$g['max_players'] ?> joueurs</span><span><?php echo icon('clock') ?> ~<?= (int)$g['average_duration'] ?> min</span></div>
      </div>
      <a class="btn btn-primary" href="<?= url('connexion') ?>">Rejoindre l'arène</a>
    </article>
  <?php endforeach; ?>
  <?php foreach ($soon as $g): ?>
    <article class="game-card soon">
      <div class="game-visual">
        <img src="<?= asset($g['image']) ?>" alt="<?= e($g['name']) ?>">
        <span class="badge">Bientôt</span>
      </div>
      <div class="game-body">
        <h3><?= e($g['name']) ?></h3>
        <p><?= e($g['description']) ?></p>
        <div class="game-meta"><span><?php echo icon('target') ?> <?= e($g['category']) ?></span></div>
      </div>
      <span class="btn btn-ghost" style="cursor:default">En préparation</span>
    </article>
  <?php endforeach; ?>
</div>

<div class="section-title">Comment ça marche</div>
<div class="feature-grid">
  <div class="feature"><div class="ico">🪙</div><h3>Achetez des Coins</h3><p>Convertissez vos FCFA en Coins depuis la boutique (1 FCFA = 17 Coins) via Airtel Money ou Moov Money.</p></div>
  <div class="feature"><div class="ico"><?php echo icon('clock') ?></div><h3>Choisissez votre file</h3><p>Chaque file (F → S) a un niveau minimum et un engagement prédéfini. Le matchmaking vous associe automatiquement.</p></div>
  <div class="feature"><div class="ico"><?php echo icon('gamepad') ?></div><h3>Affrontez votre rival</h3><p>Parties synchronisées en temps réel, chronomètre de tour, revanche en 6 secondes après la confrontation.</p></div>
  <div class="feature"><div class="ico"><?php echo icon('trophy') ?></div><h3>Gagnez tout le pot</h3><p>Le vainqueur remporte la totalité des engagements. Chaque partie rapporte aussi de l'XP pour débloquer les files supérieures.</p></div>
</div>

<?php if ($topPlayers): ?>
<div class="section-title">Top joueurs — <?= e($season['name'] ?? '') ?></div>
<div class="card">
  <div class="table-scroll"><table class="table">
    <thead><tr><th>#</th><th>Joueur</th><th>Niveau</th><th>Victoires</th><th>Winrate</th></tr></thead>
    <tbody>
    <?php foreach ($topPlayers as $i => $p): ?>
      <tr>
        <td class="num"><?= $i + 1 <= 3 ? ['🥇','🥈','🥉'][$i] : '#'.($i + 1) ?></td>
        <td><div style="display:flex;align-items:center;gap:10px"><?= avatar_html($p, 30) ?> <b><?= e($p['username']) ?></b></div></td>
        <td class="num"><?= (int)$p['current_level'] ?></td>
        <td class="num gold"><?= (int)$p['victories'] ?></td>
        <td class="num"><?= e($p['winrate']) ?>%</td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>
