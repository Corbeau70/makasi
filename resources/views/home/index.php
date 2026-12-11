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
</header>

<div class="dash">
  <div class="dash-main">
    <section class="carousel" id="carousel" aria-roledescription="carrousel" aria-label="À la une">
      <div class="slides">
        <?php foreach ($slides as $i => $s): ?>
        <article class="slide tone-<?= e($s['tone']) ?> <?= !empty($s['img']) ? 'has-img' : '' ?> <?= $i === 0 ? 'is-active' : '' ?>" role="group" aria-roledescription="diapositive" aria-label="<?= $i + 1 ?> sur <?= count($slides) ?>" <?= $i === 0 ? '' : 'aria-hidden="true"' ?>>
          <div class="slide-copy">
            <span class="pill"><?= e($s['kicker']) ?></span>
            <h2><?= e($s['title']) ?></h2>
            <p><?= e($s['text']) ?></p>
            <a class="btn btn-light btn-sm" href="<?= e($s['href']) ?>" <?= $i === 0 ? '' : 'tabindex="-1"' ?>><?= e($s['cta']) ?> <?= icon('arrow-right') ?></a>
          </div>
          <div class="slide-art"><?php if (!empty($s['img'])): ?><img class="slide-img" src="<?= e($s['img']) ?>" alt="" loading="lazy"><?php else: ?><?= game_art($s['art']) ?><?php endif; ?></div>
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

</div>
