<?php
$medal = [1 => 'gold', 2 => 'silver', 3 => 'bronze'];
$left = max(0, (int) ceil((\App\Core\Util::ts($season['ends_at']) - time()) / 86400));
?>
<header class="page-head">
  <div><span class="eyebrow">Classement saisonnier</span><h1><?= e($season['name']) ?> <?= $isCurrent ? '<span class="pill pill-live"><i class="live-dot"></i> En cours</span>' : '<span class="pill">Archivée</span>' ?></h1>
    <p class="muted small"><?= fmt_date($season['starts_at'], 'd/m/Y') ?> → <?= fmt_date($season['ends_at'], 'd/m/Y') ?><?= $isCurrent ? ' · ' . $left . ' jour' . ($left > 1 ? 's' : '') . ' restant' . ($left > 1 ? 's' : '') : '' ?> · <?= (int) $total ?> joueur<?= $total > 1 ? 's' : '' ?> classé<?= $total > 1 ? 's' : '' ?></p></div>
  <div class="page-head-actions">
    <label class="select-wrap"><span class="sr-only">Choisir une saison</span>
      <select id="seasonSelect" onchange="location.href=this.value">
        <?php foreach ($seasons as $s): ?><option value="<?= $s['status'] === 'active' ? url('classement') : url('classement/saison/' . (int) $s['id']) ?>" <?= (int) $s['id'] === (int) $season['id'] ? 'selected' : '' ?>><?= e($s['name']) ?><?= $s['status'] === 'active' ? ' (en cours)' : '' ?></option><?php endforeach; ?>
      </select></label>
  </div>
</header>

<?php if ($me): ?>
<section class="my-rank card">
  <div class="my-rank-pos"><span class="muted small"><?= $me['final_rank'] !== null ? 'Classement final' : 'Votre position' ?></span><b>#<?= $me['final_rank'] ?? $me['rank'] ?></b></div>
  <dl class="pg-stats"><div><dt>Victoires</dt><dd class="pos"><?= $me['victories'] ?></dd></div><div><dt>Parties</dt><dd><?= $me['played'] ?></dd></div><div><dt>Défaites</dt><dd class="neg"><?= $me['defeats'] ?></dd></div><div><dt>Nuls</dt><dd><?= $me['draws'] ?></dd></div><div><dt>Taux</dt><dd><?= $me['win_rate'] ?> %</dd></div></dl>
</section>
<?php endif; ?>

<section class="card">
  <?php if (!$rows): ?><p class="empty"><?= icon('trophy') ?> Personne n'est encore classé. Soyez le premier : gagnez une partie !</p><?php else: ?>
  <div class="table-wrap"><table class="table table-rank">
    <thead><tr><th>#</th><th>Joueur</th><th class="num">Niveau</th><th class="num">Victoires</th><th class="num">Taux</th><th class="num">Parties</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $mine = (int) $r['user_id'] === (int) \App\Core\Auth::id(); ?>
      <tr class="<?= $mine ? 'is-me' : '' ?>">
        <td data-label="Rang"><span class="rank-n <?= isset($medal[$r['rank']]) ? 'medal-' . $medal[$r['rank']] : '' ?>"><?= $r['rank'] ?></span></td>
        <td data-label="Joueur"><a class="link-user" href="<?= $mine ? url('profil') : url('joueur/' . (int) $r['user_id']) ?>"><?= avatar($r, 'sm') ?><span><?= e($r['username']) ?><?= $mine ? ' <em class="you">vous</em>' : '' ?></span></a></td>
        <td data-label="Niveau" class="num"><?= (int) $r['level'] ?></td>
        <td data-label="Victoires" class="num"><b><?= (int) $r['victories'] ?></b></td>
        <td data-label="Taux" class="num"><?= $r['win_rate'] ?> %</td>
        <td data-label="Parties" class="num"><?= (int) $r['games_played'] ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <p class="muted small tie-note"><?= icon('info', 'ic-sm') ?> Classement : nombre de victoires, puis taux de victoire de la saison, puis nombre de parties jouées.</p>
  <?php endif; ?>
</section>
