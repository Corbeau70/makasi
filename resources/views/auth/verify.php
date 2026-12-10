<section class="center-card">
  <div class="card center-in">
    <div class="big-ic <?= $ok ? 'is-ok' : 'is-bad' ?>"><?= icon($ok ? 'check' : 'x') ?></div>
    <h1><?= $ok ? 'Adresse vérifiée' : 'Lien invalide ou expiré' ?></h1>
    <p class="muted"><?= $ok ? 'Merci ! Votre adresse électronique est maintenant confirmée.' : 'Ce lien de vérification n\'est plus valable. Demandez-en un nouveau depuis votre tableau de bord.' ?></p>
    <a class="btn btn-primary" href="<?= url('/') ?>">Continuer</a>
  </div>
</section>
