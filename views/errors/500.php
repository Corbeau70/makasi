<?php $title = 'Erreur serveur'; ?>
<div class="empty-state" style="padding:110px 20px">
  <div class="es-ico">⚠️</div>
  <h1 style="font-family:var(--font-display);font-size:40px;margin-bottom:8px">Erreur inattendue</h1>
  <p class="muted">Une erreur est survenue. Réessayez dans un instant.</p>
  <?php if (!empty($message)): ?><p class="tiny red mt-2"><?= e($message) ?></p><?php endif; ?>
  <a class="btn btn-primary mt-3" href="<?= url('accueil') ?>">Retour à l'accueil</a>
</div>
