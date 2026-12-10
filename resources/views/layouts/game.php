<?php use App\Core\{Auth, Config, View}; $u = Auth::user(); $wallet = \App\Services\WalletService::summary((int) $u['id']); ?>
<!doctype html>
<html lang="fr">
<head>
<?= View::partial('head', ['title' => $title ?? '']) ?>
</head>
<body class="theme-game">
<?php include ROOT . '/resources/views/partials/icons.php'; ?>
<header class="game-bar">
  <a class="brand" href="<?= url('/') ?>" aria-label="Retour à l'accueil"><?php include ROOT . '/resources/views/partials/logo.php'; ?><span class="brand-name"><?= e(Config::get('app.name')) ?></span></a>
  <div class="game-bar-title"><?= e($game['name'] ?? '') ?></div>
  <a class="chip coin-chip" href="<?= url('portefeuille') ?>" title="Solde disponible"><?= icon('coin', 'ic-coin') ?><b data-bind="coins"><?= coins($wallet['available']) ?></b></a>
</header>
<main id="main" class="game-main"><?= $content ?></main>
<div id="toasts" class="toasts" aria-live="polite"></div>
<?= View::partial('boot') ?>
<script src="<?= asset('js/app.js') ?>" defer></script>
<?php foreach (page_scripts() as $s): ?><script src="<?= asset('js/' . $s) ?>" defer></script><?php endforeach; ?>
</body>
</html>
