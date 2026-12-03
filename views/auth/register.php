<?php $old = $_SESSION['_old'] ?? []; ?>
<div class="auth-wrap">
  <div class="auth-card">
    <h1>Rejoindre MAKASI</h1>
    <p class="sub">Créez votre compte joueur et recevez <b class="gold">3 000 Coins</b> de bienvenue.</p>
    <form method="post" action="<?= url('inscription') ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="field">
        <label for="username">Pseudonyme</label>
        <input type="text" id="username" name="username" required minlength="3" maxlength="20" value="<?= e($old['username'] ?? '') ?>" placeholder="Ex : Axel_241">
        <div class="hint">3 à 20 caractères. Unique sur la plateforme.</div>
      </div>
      <div class="field">
        <label for="email">Adresse électronique</label>
        <input type="email" id="email" name="email" required value="<?= e($old['email'] ?? '') ?>" placeholder="vous@exemple.ga">
      </div>
      <div class="field">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required minlength="8" placeholder="8 caractères minimum">
        <div class="pw-strength"><span id="pw-bar"></span></div>
        <div class="hint">Au moins 8 caractères, une lettre et un chiffre.</div>
      </div>
      <button class="btn btn-primary btn-block" type="submit">Créer mon compte 🚀</button>
    </form>
    <div class="auth-foot">Déjà membre ? <a href="<?= url('connexion') ?>">Connectez-vous</a></div>
  </div>
</div>
<script>
document.getElementById('password').addEventListener('input', function () {
  const v = this.value;
  let score = 0;
  if (v.length >= 8) score++;
  if (/[A-Za-z]/.test(v) && /\d/.test(v)) score++;
  if (v.length >= 12 || /[^A-Za-z0-9]/.test(v)) score++;
  const bar = document.getElementById('pw-bar');
  const colors = ['#f87171', '#fbbf24', '#34d399'];
  bar.style.width = (score / 3 * 100) + '%';
  bar.style.background = colors[Math.max(0, score - 1)];
});
</script>
