<?php
$active = $g['status'] === 'active';
$illustration = upload_image('games', $g['illustration'] ?? null); // null -> repli vectoriel
?>
<article class="game-card <?= $active ? '' : 'is-soon' ?>" data-name="<?= e(mb_strtolower($g['name'])) ?>" data-category="<?= e($g['category']) ?>">
  <a class="game-card-art" href="<?= url('jeux/' . $g['slug']) ?>" tabindex="-1" aria-hidden="true"><?php if ($illustration): ?><img class="card-img" src="<?= e($illustration) ?>" alt="" loading="lazy"><?php else: ?><?= game_art($g['slug']) ?><?php endif; ?></a>
  <div class="game-card-body">
    <span class="tag"><?= e($g['category']) ?></span>
    <h3><?= e($g['name']) ?></h3>
    <p class="muted"><?= e($g['description']) ?></p>
    <div class="game-card-foot">
      <span class="muted small meta-inline"><?= icon('users', 'ic-sm') ?> <?= (int) $g['min_players'] ?> joueurs · <?= (int) $g['average_duration'] ?> min</span>
      <a class="btn btn-sm <?= $active ? 'btn-primary' : 'btn-ghost' ?>" href="<?= url('jeux/' . $g['slug']) ?>" aria-label="<?= $active ? 'Jouer à ' : 'Découvrir ' ?><?= e($g['name']) ?>"><?= $active ? 'Jouer' : 'Voir' ?> <?= icon('arrow-right') ?></a>
    </div>
  </div>
  <?php if (!$active): ?><span class="soon-badge">Bientôt</span><?php endif; ?>
</article>
