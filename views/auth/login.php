<div class="auth-wrap">
  <div class="auth-card">
    <h1>Bon retour 👋</h1>
    <p class="sub">Connectez-vous pour rejoindre l'arène MAKASI.</p>
    <form method="post" action="<?= url('connexion') ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="field">
        <label for="email">Adresse électronique</label>
        <input type="email" id="email" name="email" required autofocus placeholder="vous@exemple.ga">
      </div>
      <div class="field">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required placeholder="••••••••">
      </div>
      <button class="btn btn-primary btn-block" type="submit">Se connecter →</button>
    </form>
    <div class="auth-foot">Pas encore de compte ? <a href="<?= url('inscription') ?>">Inscrivez-vous</a></div>
    <div class="auth-demo">🧪 <b>Comptes de démonstration :</b><br>axel@demo.ga · demo1234<br>pamela@demo.ga · demo1234</div>
  </div>
</div>
