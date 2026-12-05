<?php
$title = 'Classement';
function endsIn(string $endsAt): array {
    $diff = strtotime($endsAt) - time();
    if ($diff <= 0) return ['0', 'terminée'];
    $days = floor($diff / 86400); $hours = floor(($diff % 86400) / 3600);
    return [$days . ' j ' . $hours . ' h', 'avant la fin'];
}
?>
<div class="page-head">
  <div>
    <h1><?= icon("trophy") ?> Classement</h1>
    <p>Les classements sont basés sur les victoires de la saison. Égalité départagée au taux de victoire.</p>
  </div>
</div>

<?php if ($current): [$left, $label] = endsIn($current['ends_at']); ?>
<div class="season-banner">
  <div style="font-size:34px">🏆</div>
  <div>
    <div class="s-name"><?= e($current['name']) ?></div>
    <div class="tiny muted">Une saison dure 25 jours. Les statistiques saisonnières repartent ensuite de zéro — l'XP total est conservé.</div>
  </div>
  <div class="countdown"><b><?= e($left) ?></b><small><?= e($label) ?></small></div>
  <?php if ($myRank): ?>
    <div class="countdown" style="margin-left:24px"><b>#<?= (int)$myRank ?></b><small>votre rang</small></div>
  <?php endif; ?>
</div>

<?php if (count($standings) >= 3): ?>
<div class="rank-podium">
  <?php foreach (array_slice($standings, 0, 3) as $i => $p): ?>
    <div class="podium-card">
      <span class="medal"><?= ['🥇', '🥈', '🥉'][$i] ?></span>
      <?= avatar_html($p, 54) ?>
      <div class="p-name"><?= e($p['username']) ?></div>
      <div class="p-wins"><?= (int)$p['victories'] ?> victoires</div>
      <div class="p-sub">Niveau <?= (int)$p['current_level'] ?> · <?= e($p['winrate']) ?>% · <?= (int)$p['games_played'] ?> parties</div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card" style="padding:8px">
  <?php if (!$standings): ?>
    <div class="empty-state"><div class="es-ico">🏁</div>Le classement s'étoffera dès les premières victoires de la saison.</div>
  <?php else: ?>
    <div class="table-scroll"><table class="table">
      <thead><tr><th>Rang</th><th>Joueur</th><th>Niveau</th><th>Victoires</th><th>Parties</th><th>Winrate</th></tr></thead>
      <tbody>
      <?php foreach ($standings as $i => $p): $isMe = (int)$p['user_id'] === (int)$user['id']; ?>
        <tr class="<?= $isMe ? 'rank-me' : '' ?>">
          <td class="num"><?= $i + 1 <= 3 ? ['🥇', '🥈', '🥉'][$i] : '#' . ($i + 1) ?></td>
          <td><div style="display:flex;align-items:center;gap:10px"><?= avatar_html($p, 30) ?> <b><?= e($p['username']) ?></b><?= $isMe ? ' <span class="tiny violet">(vous)</span>' : '' ?></div></td>
          <td class="num"><?= (int)$p['current_level'] ?></td>
          <td class="num gold"><?= (int)$p['victories'] ?></td>
          <td class="num"><?= (int)$p['games_played'] ?></td>
          <td class="num"><?= e($p['winrate']) ?>%</td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($archives): ?>
<div class="section-title">Saisons précédentes</div>
<?php foreach ($archives as $a): ?>
  <div class="card mb-2">
    <div class="card-title">📦 <?= e($a['season']['name']) ?>
      <span class="tiny muted"><?= e(date('d/m/Y', strtotime($a['season']['starts_at']))) ?> → <?= e(date('d/m/Y', strtotime($a['season']['ends_at']))) ?></span>
    </div>
    <?php if ($a['mine']): $wr = $a['mine']['games_played'] ? round($a['mine']['victories'] / $a['mine']['games_played'] * 100, 1) : 0; ?>
      <p class="tiny mb-2">Votre bilan : <b><?= (int)$a['mine']['victories'] ?></b> victoires · <?= (int)$a['mine']['games_played'] ?> parties · <?= e($wr) ?>% de winrate</p>
    <?php endif; ?>
    <?php if ($a['top']): ?>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <?php foreach ($a['top'] as $i => $p): ?>
          <div class="end-pill" style="display:flex;align-items:center;gap:9px">
            <?= ['🥇', '🥈', '🥉'][$i] ?> <b style="font-size:13.5px"><?= e($p['username']) ?></b>
            <span class="tiny gold"><?= (int)$p['victories'] ?> V</span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php endif; ?>
