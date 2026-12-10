<section class="center-card">
  <div class="card center-in">
    <div class="big-code"><?= (int) $status ?></div>
    <h1><?= $status === 404 ? 'Page introuvable' : 'Oups, une erreur est survenue' ?></h1>
    <p class="muted"><?= e($message) ?></p>
    <a class="btn btn-primary" href="<?= url('/') ?>">Retour à l'accueil</a>
  </div>
</section>
