<?php
/** @var string $title */
/** @var string $content */
$me = \App\Core\Auth::user();
$isAuth = $me !== null;
$active = \App\Core\Router::currentPath();
$flashError = flash('error'); $flashSuccess = flash('success'); $flashInfo = flash('info');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= e($title ?? 'MAKASI') ?> — MAKASI</title>
<meta name="description" content="MAKASI — Arène de jeux de société en ligne. Défiez d'autres joueurs, montez en niveau et remportez des Coins.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<link rel="icon" type="image/svg+xml" href="<?= asset('icons/favicon.svg') ?>">
</head>
<body class="<?= $isAuth ? 'is-auth' : 'is-guest' ?>">
<div class="bg-fx" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span><span class="blob b3"></span><span class="grid-overlay"></span></div>

<?php if ($isAuth): ?>
<header class="topbar">
  <div class="topbar-left">
    <a class="brand" href="<?= url('accueil') ?>">
      <span class="brand-mark">M</span>
      <span class="brand-name">MAKASI</span>
    </a>
  </div>

  <div class="topbar-right">
    <div class="xp-chip" id="xp-chip" title="Progression">
      <span class="lvl-badge" id="tb-level"><?= (int)$me['current_level'] ?></span>
      <div class="xp-bar"><div class="xp-fill" id="tb-xp" style="width:0%"></div></div>
    </div>
    <a class="coin-chip" href="<?= url('portefeuille') ?>" title="Portefeuille">
      <svg class="coin-ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="url(#gcoin)"/><circle cx="12" cy="12" r="7" fill="none" stroke="rgba(0,0,0,.25)" stroke-width="1.6"/><path d="M12 7v10M9.4 9.2c0-1 1.1-1.7 2.6-1.7s2.6.7 2.6 1.7c0 2.6-5.2 1.7-5.2 4.3 0 1 1.1 1.8 2.6 1.8s2.6-.8 2.6-1.8" fill="none" stroke="rgba(0,0,0,.35)" stroke-width="1.5" stroke-linecap="round"/><defs><linearGradient id="gcoin" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fde047"/><stop offset="1" stop-color="#f59e0b"/></linearGradient></defs></svg>
      <b id="tb-coins"><?= coins((int)$me['balance_available']) ?></b>
      <?php if ((int)$me['balance_reserved'] > 0): ?><small class="reserved" id="tb-reserved" title="Coins réservés">⟳ <?= coins((int)$me['balance_reserved']) ?></small><?php endif; ?>
    </a>

    <div class="notif-wrap">
      <button class="icon-btn" id="notif-btn" aria-label="Notifications">
        <?= icon('bell') ?><span class="notif-dot hidden" id="notif-dot"></span>
      </button>
      <div class="notif-panel hidden" id="notif-panel">
        <div class="notif-head"><b>Notifications</b><button id="notif-readall" class="link-btn">Tout marquer comme lu</button></div>
        <div class="notif-list" id="notif-list"><div class="notif-empty">Chargement…</div></div>
      </div>
    </div>

    <a class="user-chip" href="<?= url('profil') ?>">
      <?= avatar_html($me, 34) ?>
      <span class="user-name"><?= e($me['username']) ?></span>
    </a>

    <a class="btn btn-ghost btn-sm logout-link" href="<?= url('deconnexion') ?>" aria-label="Déconnexion"><span class="logout-label">Déconnexion</span><?= icon('logout') ?></a>
  </div>
</header>

<nav class="bottom-nav" aria-label="Navigation principale">
  <a href='<?= url('accueil') ?>' class='<?= $active === 'accueil' ? 'active' : '' ?>'>
    <?= icon('home') ?>
    <span>Accueil</span>
  </a>
  <a href='<?= url('classement') ?>' class='<?= $active === 'classement' ? 'active' : '' ?>'>
    <?= icon('trophy') ?>
    <span>Classement</span>
  </a>
  <a href='<?= url('social') ?>' class='<?= $active === 'social' ? 'active' : '' ?>'>
    <?= icon('users') ?>
    <span>Amis</span>
  </a>
  <a href='<?= url('boutique') ?>' class='<?= $active === 'boutique' ? 'active' : '' ?>'>
    <?= icon('cart') ?>
    <span>Boutique</span>
  </a>
</nav>
<?php else: ?>
<header class="topbar guest">
  <a class="brand" href="<?= url('') ?>">
    <span class="brand-mark">M</span><span class="brand-name">MAKASI</span>
  </a>
  <nav class="main-nav">
    <a href="<?= url('') ?>"><?= icon('home') ?>Accueil</a>
    <a href="<?= url('classement') ?>"><?= icon('trophy') ?>Classement</a>
  </nav>
  <div class="topbar-right">
    <a class="btn btn-ghost btn-sm" href="<?= url('connexion') ?>">Connexion</a>
    <a class="btn btn-primary btn-sm" href="<?= url('inscription') ?>">Créer un compte</a>
  </div>
</header>
<?php endif; ?>

<main class="page">
<?php foreach ([['error', $flashError], ['success', $flashSuccess], ['info', $flashInfo]] as [$type, $msg]): ?>
  <?php if ($msg): ?><div class="flash flash-<?= $type ?>"><?= e($msg) ?></div><?php endif; ?>
<?php endforeach; ?>
<?= $content ?>
</main>

<footer class="footer">
  <div>© <?= date('Y') ?> <b>MAKASI</b> — Arène de jeux de société en ligne · Libreville 🇬🇦</div>
  <div class="footer-links">
    <span>Plateforme de démonstration — paiements simulés</span>
  </div>
</footer>

<script>
window.MAKASI = {
  base: <?= json_encode(base_url()) ?>,
  csrf: <?= json_encode(csrf_token()) ?>,
  auth: <?= json_encode($isAuth) ?>
};
</script>
<script src="<?= asset('js/app.js') ?>"></script>
<?= isset($scripts) ? $scripts : '' ?>
</body>
</html>
