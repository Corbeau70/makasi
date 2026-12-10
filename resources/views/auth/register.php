<?php page_script('auth.js'); ?>
<section class="auth">
  <aside class="auth-aside" aria-hidden="true">
    <div class="auth-art"><?= game_art('trophy') ?></div>
    <h2>Rejoignez l'arène.</h2>
    <p>Votre portefeuille, votre progression et vos statistiques sont créés dès l'inscription. Vous démarrez au niveau 0.</p>
  </aside>
  <div class="auth-card">
    <h1>Créer un compte</h1>
    <p class="muted">Quelques secondes suffisent pour commencer à jouer.</p>
    <form class="form" data-api="/auth/register" data-method="POST" data-then="register" data-redirect="<?= e($next) ?>" novalidate>
      <div class="field"><label for="username">Pseudonyme</label>
        <input id="username" name="username" type="text" autocomplete="username" minlength="3" maxlength="20" required>
        <p class="hint">3 à 20 caractères : lettres, chiffres, « _ » ou « - ».</p>
        <p class="field-error" data-error-for="username"></p></div>
      <div class="field"><label for="email">Adresse électronique</label>
        <input id="email" name="email" type="email" autocomplete="email" inputmode="email" required>
        <p class="field-error" data-error-for="email"></p></div>
      <div class="field"><label for="password">Mot de passe</label>
        <div class="input-eye"><input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
          <button type="button" class="eye" data-toggle-pass aria-label="Afficher le mot de passe"><?= icon('eye') ?></button></div>
        <div class="strength" id="strength" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
        <p class="hint">8 caractères minimum, avec une majuscule, une minuscule et un chiffre.</p>
        <p class="field-error" data-error-for="password"></p></div>
      <div class="field"><label for="password_confirm">Confirmer le mot de passe</label>
        <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required>
        <p class="field-error" data-error-for="password_confirm"></p></div>
      <div class="field"><label class="check"><input type="checkbox" name="accept_terms" value="1" required><span>J'accepte les <a href="<?= url('conditions') ?>" target="_blank" rel="noopener">conditions d'utilisation</a></span></label>
        <p class="field-error" data-error-for="accept_terms"></p></div>
      <p class="form-error" data-form-error role="alert"></p>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Créer mon compte</button>
    </form>
    <p class="auth-alt">Déjà inscrit ? <a href="<?= url('connexion') ?>">Se connecter</a></p>
  </div>
</section>
