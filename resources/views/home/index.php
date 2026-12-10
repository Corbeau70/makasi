<?php page_script('home.js'); ?>
<?php
use App\Core\Auth;
$user = Auth::user();
$order = ['Jeux de cartes', 'Jeux de dés', 'Jeux de stratégie', 'Jeux de réflexion'];
$groups = [];
foreach ($games as $g) { $groups[$g['category']][] = $g; }
uksort($groups, function ($a, $b) use ($order) {
    $ia = array_search($a, $order, true); $ib = array_search($b, $order, true);
    return ($ia === false ? 99 : $ia) <=> ($ib === false ? 99 : $ib);
});
$maxed = !$next;
?>
<?php if (!$user['email_verified_at']): ?>
<div class="notice notice-info" id="verifyNotice">
  <?= icon('mail') ?>
  <p>Votre adresse électronique n'est pas encore vérifiée. <a id="verifyLink" href="#" hidden>Confirmer maintenant (mode simulation)</a></p>
  <button class="btn btn-ghost btn-sm" type="button" id="resendVerify">Renvoyer le lien</button>
</div>
<?php endif; ?>

<header class="page-head">
  <div><span class="eyebrow">Tableau de bord</span><h1>Bonjour, <?= e($user['username']) ?></h1></div>
  <div class="page-head-actions"><a class="btn btn-primary" href="<?= url('jeux/puissance4') ?>"><?= icon('swords') ?> Jouer à Puissance 4</a></div>
</header>

<div class="dash">
  <div class="dash-main">
    <section class="carousel" id="carousel" aria-roledescription="carrousel" aria-label="À la une">
      <div class="slides">
        <?php foreach ($slides as $i => $s): ?>
        <article class="slide tone-<?= e($s['tone']) ?> <?= $i === 0 ? 'is-active' : '' ?>" role="group" aria-roledescription="diapositive" aria-label="<?= $i + 1 ?> sur <?= count($slides) ?>" <?= $i === 0 ? '' : 'aria-hidden="true"' ?>>
          <div class="slide-copy">
            <span class="pill"><?= e($s['kicker']) ?></span>
            <h2><?= e($s['title']) ?></h2>
            <p><?= e($s['text']) ?></p>
            <a class="btn btn-light btn-sm" href="<?= e($s['href']) ?>" <?= $i === 0 ? '' : 'tabindex="-1"' ?>><?= e($s['cta']) ?> <?= icon('arrow-right') ?></a>
          </div>
          <div class="slide-art"><?= game_art($s['art']) ?></div>
        </article>
        <?php endforeach; ?>
      </div>
      <div class="carousel-ctl">
        <button class="icon-btn" type="button" data-car="prev" aria-label="Diapositive précédente"><?= icon('chevron-left') ?></button>
        <div class="dots"><?php foreach ($slides as $i => $s): ?><button type="button" class="dot <?= $i === 0 ? 'is-active' : '' ?>" data-dot="<?= $i ?>" aria-label="Aller à la diapositive <?= $i + 1 ?>"></button><?php endforeach; ?></div>
        <button class="icon-btn" type="button" data-car="next" aria-label="Diapositive suivante"><?= icon('chevron-right') ?></button>
      </div>
    </section>

    <section id="catalogue" aria-labelledby="cat-title">
      <div class="catalog-head">
        <h2 id="cat-title">Catalogue des jeux</h2>
        <label class="search" for="gameSearch"><?= icon('search') ?><input id="gameSearch" type="search" placeholder="Rechercher un jeu par son nom…" autocomplete="off"></label>
      </div>
      <div class="filters" role="group" aria-label="Filtrer par catégorie">
        <button type="button" class="filter is-active" data-filter="all">Tous</button>
        <?php foreach (array_keys($groups) as $cat): ?><button type="button" class="filter" data-filter="<?= e($cat) ?>"><?= e($cat) ?></button><?php endforeach; ?>
      </div>
      <?php foreach ($groups as $cat => $list): ?>
      <section class="cat-section" data-category="<?= e($cat) ?>">
        <h3 class="cat-title"><?= e($cat) ?></h3>
        <div class="game-grid"><?php foreach ($list as $g) { include ROOT . '/resources/views/partials/game_card.php'; } ?></div>
      </section>
      <?php endforeach; ?>
      <p class="empty" id="noResults" hidden><?= icon('search') ?> Aucun jeu ne correspond à votre recherche.</p>
    </section>
  </div>

  <aside class="dash-side">
    <section class="card progress-card">
      <div class="eyebrow">Ma progression</div>
      <div class="level-big"><span class="level-num" data-bind="level"><?= $progress['level'] ?></span><span class="level-lbl">Niveau</span></div>
      <div class="xpbar xpbar-lg" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $progress['percent'] ?>"><i data-bind="xp-bar" style="width:<?= $progress['percent'] ?>%"></i></div>
      <p class="muted small"><b data-bind="xp-into"><?= $progress['xp_into_level'] ?></b> / <b data-bind="xp-need"><?= $progress['xp_needed'] ?></b> XP avant le niveau suivant</p>
      <?php if ($next): ?>
        <div class="next-unlock <?= rank_class($next['name']) ?>">
          <div class="rank-emblem rank-emblem-sm"><span><?= e($next['name']) ?></span></div>
          <div><b>File <?= e($next['name']) ?></b><span class="muted small">Niveau <?= (int) $next['min_level'] ?> · encore <?= coins($next['xp_missing']) ?> XP</span></div>
          <?= icon('lock', 'ic-muted') ?>
        </div>
      <?php else: ?><p class="small ok-text"><?= icon('check') ?> Toutes les files sont débloquées.</p><?php endif; ?>
      <p class="muted small xp-rules">Victoire +5 XP · Nul +3 XP · Défaite +1 XP</p>
    </section>

    <section class="card season-card">
      <div class="eyebrow"><?= e($season['name']) ?></div>
      <?php if ($myPos): ?>
        <div class="season-rank"><span class="muted small">Votre rang</span><b>#<?= $myPos['rank'] ?></b></div>
        <p class="muted small"><?= $myPos['victories'] ?> victoire<?= $myPos['victories'] > 1 ? 's' : '' ?> · <?= $myPos['played'] ?> partie<?= $myPos['played'] > 1 ? 's' : '' ?> · <?= $myPos['win_rate'] ?> %</p>
      <?php else: ?>
        <p class="muted">Pas encore classé. Jouez une partie pour entrer dans le classement de la saison.</p>
      <?php endif; ?>
      <p class="small"><?= icon('clock', 'ic-sm') ?> <?= $daysLeft ?> jour<?= $daysLeft > 1 ? 's' : '' ?> restant<?= $daysLeft > 1 ? 's' : '' ?></p>
      <a class="btn btn-ghost btn-block btn-sm" href="<?= url('classement') ?>">Voir le classement <?= icon('arrow-right') ?></a>
    </section>
  </aside>
</div>
