<section class="auth">
  <aside class="auth-aside" aria-hidden="true">
    <div class="auth-art"><?= game_art('puissance4') ?></div>
    <h2>Content de vous revoir.</h2>
    <p>Votre prochain duel vous attend. Reprenez là où vous vous êtes arrêté.</p>
  </aside>
  <div class="auth-card">
    <h1>Connexion</h1>
    <p class="muted">Accédez à votre compte pour rejoindre une file d'attente.</p>
    <form class="form" data-api="/auth/login" data-method="POST" data-then="redirect" data-redirect="<?= e($next) ?>" novalidate>
      <div class="field"><label for="email">Adresse électronique</label>
        <input id="email" name="email" type="email" autocomplete="email" inputmode="email" required>
        <p class="field-error" data-error-for="email"></p></div>
      <div class="field"><label for="password">Mot de passe</label>
        <div class="input-eye"><input id="password" name="password" type="password" autocomplete="current-password" required>
          <button type="button" class="eye" data-toggle-pass aria-label="Afficher le mot de passe"><?= icon('eye') ?></button></div>
        <p class="field-error" data-error-for="password"></p></div>
      <p class="form-error" data-form-error role="alert"></p>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Se connecter</button>
    </form>
    <p class="auth-alt">Pas encore de compte ? <a href="<?= url('inscription') ?>">Créer un compte</a></p>
  </div>
</section>
