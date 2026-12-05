<?php $title = 'Accueil'; ?>
<?php
$bannerMap = [
    'puissance4' => 'banners/puissance4.svg',
    'bataille'   => 'banners/bataille.svg',
    'yams'       => 'banners/yams.svg',
    'dames'      => 'banners/dames.svg',
];
?>
<div class="page-head">
  <div>
    <h1><span class="grad-text">Arène MAKASI</span></h1>
    <p>Tous les jeux, les défis et les actualités de la plateforme.</p>
  </div>
  <form class="search-bar" onsubmit="return false;">
    <?= icon('search') ?>
    <input type="search" id="game-search" placeholder="Rechercher un jeu…" autocomplete="off">
  </form>
</div>

<?php if ($activeMatch): ?>
  <div class="flash flash-info"><?= icon('gamepad') ?> Vous avez une partie en cours — <a href="<?= url('partie/'.$activeMatch['id']) ?>" style="text-decoration:underline;font-weight:700">revenir dans l'arène</a></div>
<?php elseif ($activeEntry): ?>
  <div class="flash flash-info"><?= icon('clock') ?> Recherche d'adversaire en cours (file <?= e($activeEntry['queue_name']) ?>) — <a href="<?= url('salle-attente') ?>" style="text-decoration:underline;font-weight:700">ouvrir la salle d'attente</a></div>
<?php endif; ?>

<!-- ============ CAROUSEL DES JEUX ============ -->
<section class="carousel-wrap" aria-label="Présentation des jeux">
  <div class="carousel" id="carousel">
    <div class="carousel-track" id="carousel-track">
      <?php foreach (array_merge($games, $soon) as $i => $g): ?>
        <div class="carousel-slide">
          <img src="<?= asset($bannerMap[$g['slug']] ?? $g['image']) ?>" alt="<?= e($g['name']) ?>" draggable="false">
          <div class="slide-overlay">
            <?php if ($g['status'] === 'active'): ?>
              <span class="badge live"><?= icon('flame') ?> Disponible</span>
            <?php else: ?>
              <span class="badge"><?= icon('clock') ?> Bientôt</span>
            <?php endif; ?>
            <h3><?= e($g['name']) ?></h3>
            <p><?= e($g['description']) ?></p>
            <?php if ($g['status'] === 'active'): ?>
              <a class="btn btn-gold" href="<?= url('jeu/'.$g['slug']) ?>"><?= icon('play') ?> Jouer maintenant</a>
            <?php else: ?>
              <a class="btn btn-blue" href="<?= url('jeu/'.$g['slug']) ?>"><?= icon('search') ?> Découvrir</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <button class="carousel-arrow prev" id="carousel-prev" aria-label="Diapositive précédente"><?= icon('chevron-left') ?></button>
    <button class="carousel-arrow next" id="carousel-next" aria-label="Diapositive suivante"><?= icon('chevron-right') ?></button>
  </div>
  <div class="carousel-dots" id="carousel-dots" role="tablist" aria-label="Indicateurs du carousel">
    <?php foreach (array_merge($games, $soon) as $i => $g): ?>
      <button class="carousel-dot <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>" aria-label="Aller à la diapositive <?= $i + 1 ?>"></button>
    <?php endforeach; ?>
  </div>
</section>

<!-- ============ JEUX POPULAIRES ============ -->
<section class="home-section">
  <div class="section-title"><?= icon('flame') ?> Populaires en ce moment</div>
  <div class="games-grid" id="games-grid">
    <?php foreach ($popular as $g): ?>
      <article class="game-card" data-name="<?= e(mb_strtolower($g['name'])) ?>">
        <div class="game-visual">
          <img src="<?= asset($g['image']) ?>" alt="<?= e($g['name']) ?>">
          <span class="badge live">● Disponible</span>
        </div>
        <div class="game-body">
          <h3><?= e($g['name']) ?></h3>
          <p><?= e($g['description']) ?></p>
          <div class="game-meta"><span><?= icon('target') ?> <?= e($g['category']) ?></span><span><?= icon('clock') ?> ~<?= (int)$g['average_duration'] ?> min</span></div>
        </div>
        <a class="btn btn-gold" href="<?= url('jeu/'.$g['slug']) ?>"><?= icon('play') ?> Jouer maintenant</a>
      </article>
    <?php endforeach; ?>
    <div class="empty-state hidden" id="no-result" style="grid-column:1/-1"><div class="es-ico"><?= icon('search') ?></div>Aucun jeu ne correspond à votre recherche.</div>
  </div>
</section>

<!-- ============ NOUVEAUTÉS (JEUX À VENIR) ============ -->
<?php if ($soon): ?>
<section class="home-section">
  <div class="section-title"><?= icon('sparkles') ?> Nouveautés — bientôt dans l'arène</div>
  <div class="games-grid">
    <?php foreach ($soon as $g): ?>
      <article class="game-card soon">
        <div class="game-visual"><img src="<?= asset($g['image']) ?>" alt=""><span class="badge"><?= icon('clock') ?> Bientôt</span></div>
        <div class="game-body"><h3><?= e($g['name']) ?></h3><p><?= e($g['description']) ?></p></div>
        <span class="btn btn-ghost" style="cursor:default"><?= icon('lock') ?> En préparation</span>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ============ ACTUALITÉS ============ -->
<section class="home-section">
  <div class="section-title"><?= icon('megaphone') ?> Actualités de la plateforme</div>
  <div class="news-grid">
    <?php foreach ($news as $n): ?>
      <article class="news-card tone-<?= e($n['tone']) ?>">
        <div class="news-ico"><?= icon($n['icon']) ?></div>
        <div class="news-body">
          <h4><?= e($n['title']) ?></h4>
          <p><?= e($n['text']) ?></p>
          <?php if ($n['cta']): ?><a class="link-btn" href="<?= url($n['cta']['url']) ?>"><?= e($n['cta']['label']) ?> <?= icon('arrow-right') ?></a><?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php ob_start(); ?>
<script src="<?= asset('js/carousel.js') ?>"></script>
<script src="<?= asset('js/home.js') ?>"></script>
<?php $scripts = ob_get_clean(); ?>
