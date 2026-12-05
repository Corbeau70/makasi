<?php
$title = 'Mon profil';
$winrate = ($global['played'] ?? 0) > 0 ? round(($global['wins'] ?? 0) / $global['played'] * 100, 1) : 0;
$palettes = ['v1' => '#8b5cf6,#d946ef', 'v2' => '#0ea5e9,#22d3ee', 'v3' => '#f59e0b,#ef4444', 'v4' => '#10b981,#84cc16', 'v5' => '#ec4899,#f97316', 'v6' => '#6366f1,#0ea5e9'];
?>
<div class="profile-head">
  <?= avatar_html($user, 84) ?>
  <div class="p-id">
    <h2><?= e($user['username']) ?></h2>
    <div class="p-meta">ID joueur #<?= str_pad((string)$user['id'], 5, '0', STR_PAD_LEFT) ?> · Inscrit le <?= e(date('d/m/Y', strtotime($user['created_at']))) ?> · Solde <b class="gold"><?= coins((int)$user['balance_available']) ?> 🪙</b></div>
    <div class="mt-2" style="display:flex;align-items:center;gap:12px;max-width:420px">
      <span class="lvl-badge" style="width:42px;height:42px;font-size:15px"><?= (int)$user['current_level'] ?></span>
      <div style="flex:1">
        <div class="tiny" style="margin-bottom:5px"><?= $inLevel ?>/<?= $need ?> XP vers le niveau <?= (int)$user['current_level'] + 1 ?></div>
        <div class="xp-bar" style="width:100%"><div class="xp-fill" style="width:<?= $pct ?>%"></div></div>
      </div>
    </div>
  </div>
  <a class="btn btn-ghost btn-sm" href="<?= url('social') ?>"><?= icon('users') ?> Mes amis</a>
</div>

<div class="section-title" style="margin-top:0"><?= icon('wallet') ?> Portefeuille</div>
<div class="dash-grid" style="grid-template-columns: 1fr 1fr; margin-bottom: 26px">
  <div class="balance-card">
    <div class="lbl"><?= icon('coin') ?> Solde disponible</div>
    <div class="val"><?= coins((int)$user['balance_available']) ?> <small style="font-size:15px">Coins</small></div>
    <?php if ((int)$user['balance_reserved'] > 0): ?>
      <div class="sub">⟳ <?= coins((int)$user['balance_reserved']) ?> Coins réservés</div>
    <?php endif; ?>
    <div class="mt-2"><a class="btn btn-gold btn-sm" href="<?= url('portefeuille') ?>"><?= icon('wallet') ?> Gérer mon portefeuille</a></div>
  </div>
  <div class="card">
    <div class="card-title"><?= icon('star') ?> Progression</div>
    <div style="display:flex;align-items:center;gap:14px">
      <span class="lvl-badge" style="width:52px;height:52px;font-size:19px"><?= (int)$user['current_level'] ?></span>
      <div style="flex:1">
        <div style="font-size:13px;margin-bottom:7px"><b>Niveau <?= (int)$user['current_level'] ?></b> — <?= $inLevel ?>/<?= $need ?> XP</div>
        <div class="xp-bar" style="width:100%"><div class="xp-fill" style="width:<?= $pct ?>%"></div></div>
      </div>
    </div>
    <div class="tiny muted mt-2">Victoire +5 XP · Nul +3 XP · Défaite +1 XP</div>
    <a class="btn btn-ghost btn-sm btn-block mt-2" href="<?= url('classement') ?>"><?= icon('trophy') ?> Voir le classement</a>
  </div>
</div>

<div class="section-title"><?= icon('target') ?> Statistiques générales</div>
<div class="stats-grid">
  <div class="stat-box"><b><?= (int)($global['played'] ?? 0) ?></b><span>Parties jouées</span></div>
  <div class="stat-box"><b class="green"><?= (int)($global['wins'] ?? 0) ?></b><span>Victoires</span></div>
  <div class="stat-box"><b class="red"><?= (int)($global['losses'] ?? 0) ?></b><span>Défaites</span></div>
  <div class="stat-box"><b class="violet"><?= (int)($global['draws'] ?? 0) ?></b><span>Matchs nuls</span></div>
  <div class="stat-box"><b class="gold"><?= e($winrate) ?>%</b><span>Taux de victoire</span></div>
</div>

<?php if ($perGame): ?>
<div class="section-title">Statistiques par jeu</div>
<div class="card">
  <div class="table-scroll"><table class="table">
    <thead><tr><th>Jeu</th><th>Jouées</th><th>V</th><th>D</th><th>N</th><th>Winrate</th></tr></thead>
    <tbody>
    <?php foreach ($perGame as $s): $wr = $s['games_played'] ? round($s['victories'] / $s['games_played'] * 100, 1) : 0; ?>
      <tr>
        <td><div style="display:flex;align-items:center;gap:10px"><img src="<?= asset($s['image']) ?>" style="width:40px;height:28px;object-fit:cover;border-radius:7px" alt=""><b><?= e($s['name']) ?></b></div></td>
        <td class="num"><?= (int)$s['games_played'] ?></td>
        <td class="num green"><?= (int)$s['victories'] ?></td>
        <td class="num red"><?= (int)$s['defeats'] ?></td>
        <td class="num"><?= (int)$s['draws'] ?></td>
        <td class="num gold"><?= e($wr) ?>%</td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>

<div class="section-title">Historique des parties</div>
<div class="card" style="padding:12px">
  <?php if (!$history): ?>
    <div class="empty-state"><div class="es-ico">🎮</div>Aucune partie jouée pour l'instant.</div>
  <?php else: foreach ($history as $h): ?>
    <div class="history-item">
      <?= avatar_html(['username' => $h['opponent'] ?? '—', 'avatar' => $h['opponent_avatar'] ?? 'v1'], 38) ?>
      <div class="h-main">
        <div class="h-title">vs <?= e($h['opponent'] ?? 'Adversaire') ?> · <?= e($h['game_name']) ?></div>
        <div class="h-sub">File <?= e($h['queue_name']) ?> · <?= e(date('d/m/Y H:i', strtotime($h['created_at']))) ?></div>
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
</div>

<div class="section-title">Paramètres du compte</div>
<div class="dash-grid">
  <div class="card">
    <div class="card-title">Informations personnelles</div>
    <form id="profile-form">
      <div class="field">
        <label for="p-username">Pseudonyme</label>
        <input type="text" id="p-username" value="<?= e($user['username']) ?>" maxlength="20" required>
      </div>
      <div class="field">
        <label>Photo de profil</label>
        <div class="avatar-picker">
          <?php foreach ($palettes as $key => $pal): ?>
            <div class="avatar-pick <?= $user['avatar'] === $key ? 'selected' : '' ?>" data-avatar="<?= e($key) ?>" style="background:linear-gradient(135deg,<?= e($pal) ?>)"><?= e(mb_strtoupper(mb_substr($user['username'], 0, 1))) ?></div>
          <?php endforeach; ?>
        </div>
      </div>
      <button class="btn btn-primary btn-sm" type="submit">Enregistrer</button>
    </form>
  </div>
  <div class="card">
    <div class="card-title">Changer le mot de passe</div>
    <form id="password-form">
      <div class="field"><label for="cur-pass">Mot de passe actuel</label><input type="password" id="cur-pass" required></div>
      <div class="field"><label for="new-pass">Nouveau mot de passe</label><input type="password" id="new-pass" required minlength="8"></div>
      <button class="btn btn-ghost btn-sm" type="submit">Modifier</button>
    </form>
  </div>
</div>

<?php ob_start(); ?>
<script>
(function () {
  let avatar = '<?= e($user['avatar']) ?>';
  document.querySelectorAll('.avatar-pick').forEach(p => {
    p.addEventListener('click', () => {
      document.querySelectorAll('.avatar-pick').forEach(x => x.classList.remove('selected'));
      p.classList.add('selected');
      avatar = p.dataset.avatar;
    });
  });
  document.getElementById('profile-form').addEventListener('submit', async e => {
    e.preventDefault();
    const fd = new FormData();
    fd.append('username', document.getElementById('p-username').value);
    fd.append('avatar', avatar);
    const res = await fetch(M.base + 'index.php?r=profil', { method: 'POST',
      headers: { 'X-CSRF-Token': M.csrf }, body: fd });
    const d = await res.json();
    if (d.ok) { toast(d.message, 'success'); setTimeout(() => location.reload(), 800); }
    else toast(d.error || 'Erreur', 'error');
  });
  document.getElementById('password-form').addEventListener('submit', async e => {
    e.preventDefault();
    const fd = new FormData();
    fd.append('current_password', document.getElementById('cur-pass').value);
    fd.append('new_password', document.getElementById('new-pass').value);
    const res = await fetch(M.base + 'index.php?r=profil/mot-de-passe', { method: 'POST',
      headers: { 'X-CSRF-Token': M.csrf }, body: fd });
    const d = await res.json();
    if (d.ok) { toast(d.message, 'success'); e.target.reset(); }
    else toast(d.error || 'Erreur', 'error');
  });
})();
</script>
<?php $scripts = ob_get_clean(); ?>
