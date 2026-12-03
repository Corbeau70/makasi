<?php
declare(strict_types=1);
session_name('MAKASI_SESSID');
session_start();
$config = require __DIR__.'/config/config.php';

$errors = [];
$done = false;

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $config['db']['host'], $config['db']['port']),
        $config['db']['user'], $config['db']['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $sql = file_get_contents(__DIR__.'/database/schema.sql');
        $pdo->exec($sql);
        $pdo->exec('USE `'.$config['db']['name'].'`');

        require __DIR__.'/app/Core/helpers.php';
        $GLOBALS['config'] = $config;
        seed($pdo);
        touch(__DIR__.'/storage/installed.lock');
        $done = true;
    }
} catch (Throwable $e) {
    $errors[] = $e->getMessage();
}

function seed(PDO $pdo): void
{
    $now = date('Y-m-d H:i:s');
    $insertUser = function (string $u, string $mail, string $pass, string $avatar) use ($pdo) {
        $pdo->prepare('INSERT INTO users (username,email,password,avatar,status,created_at) VALUES (?,?,?,?,?,?)')
            ->execute([$u, $mail, password_hash($pass, PASSWORD_DEFAULT), $avatar, 'active', date('Y-m-d H:i:s')]);
        return (int)$pdo->lastInsertId();
    };

    // ---- Jeux ----
    $games = [
        ['Puissance 4', 'puissance4', 'Réflexion',
         'Alignez quatre pions avant votre adversaire dans ce grand classique des jeux de société, revisité en duel compétitif en temps réel.',
         'assets/img/games/puissance4.svg', 2, 2, 10,
         "Chaque joueur possède 21 pions d'une couleur.\nÀ tour de rôle, chaque joueur dépose un pion dans la colonne de son choix : le pion tombe jusqu'à la case libre la plus basse.\nLe premier à aligner quatre pions horizontalement, verticalement ou en diagonale remporte la partie.\nSi la grille est remplie sans alignement, la partie est déclarée nulle.\nUn chronomètre de tour est appliqué : après plusieurs dépassements, la partie est déclarée perdue par forfait.",
         'puissance4', 'active'],
        ['Bataille Royale', 'bataille', 'Cartes',
         'Le duel de cartes ultime. Chaque manche, la carte la plus forte rafla le pot — saurez-vous tenir jusqu\'à la fin ?',
         'assets/img/games/cards.svg', 2, 2, 8,
         "Règles détaillées disponibles prochainement.", 'bataille', 'inactive'],
        ['Yam\'s Pro', 'yams', 'Dés',
         'Lancez, relancez, combinez. Le Yak des dés devient une discipline de haut niveau.',
         'assets/img/games/dice.svg', 2, 4, 20,
         "Règles détaillées disponibles prochainement.", 'yams', 'inactive'],
        ['Dames Éclair', 'dames', 'Stratégie',
         'Les damiers classiques en format rapide pour des confrontations nerveuses.',
         'assets/img/games/board.svg', 2, 2, 15,
         "Règles détaillées disponibles prochainement.", 'dames', 'inactive'],
    ];
    $gameIds = [];
    $stmt = $pdo->prepare('INSERT INTO games (name,slug,category,description,image,min_players,max_players,average_duration,rules,module_path,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($games as $g) {
        $stmt->execute([...$g, $now]);
        $gameIds[$g[1]] = (int)$pdo->lastInsertId();
    }

    // ---- Files d'attente (grille officielle) ----
    $queuesCfg = [
        ['F', 0, 1530], ['E', 3, 2975], ['D', 13, 5950], ['C', 28, 11900],
        ['B', 48, 23800], ['A', 72, 44200], ['S', 100, 85000],
    ];
    $qStmt = $pdo->prepare('INSERT INTO queues (game_id,name,min_level,entry_amount,status,created_at) VALUES (?,?,?,?,?,?)');
    foreach ($queuesCfg as [$name, $lvl, $amount]) {
        $qStmt->execute([$gameIds['puissance4'], $name, $lvl, $amount, 'active', $now]);
    }

    // ---- Saisons ----
    $pdo->prepare('INSERT INTO seasons (name,starts_at,ends_at,status) VALUES (?,?,?,?)')
        ->execute(['Saison 0 — Pré-lancement', date('Y-m-d H:i:s', strtotime('-50 days')), date('Y-m-d H:i:s', strtotime('-25 days')), 'archived']);
    $pdo->prepare('INSERT INTO seasons (name,starts_at,ends_at,status) VALUES (?,?,?,?)')
        ->execute(['Saison 1', $now, date('Y-m-d H:i:s', strtotime('+25 days')), 'active']);
    $activeSeason = (int)$pdo->lastInsertId();

    // ---- Bot ----
    $botId = $insertUser('Zéphyr', 'bot@makasi.local', bin2hex(random_bytes(12)), 'bot');
    $pdo->prepare('INSERT INTO wallets (user_id,balance_available,balance_reserved) VALUES (?,?,0)')->execute([$botId, 50000000]);
    $pdo->prepare('INSERT INTO player_progress (user_id,total_xp,current_level) VALUES (?,?,?)')->execute([$botId, 999999, 120]);

    // ---- Comptes de démonstration ----
    $demo = [
        ['Axel_241', 'axel@demo.ga', 'demo1234', 'v1', 45000, 96, 540, 42, 38, 10, 6],
        ['Pamela_241', 'pamela@demo.ga', 'demo1234', 'v5', 61200, 88, 470, 36, 30, 12, 4],
    ];
    $ids = [];
    foreach ($demo as [$u, $mail, $pass, $av, $coins, $xp, , , , , ]) {
        $id = $insertUser($u, $mail, $pass, $av);
        $ids[] = $id;
        $pdo->prepare('INSERT INTO wallets (user_id,balance_available,balance_reserved) VALUES (?,?,0)')->execute([$id, $coins]);
        $pdo->prepare('INSERT INTO player_progress (user_id,total_xp,current_level) VALUES (?,?,?)')->execute([$id, $xp, level_from_xp($xp)]);
    }

    // Amitié de démonstration
    $pdo->prepare('INSERT INTO friendships (requester_id,receiver_id,status) VALUES (?,?,?)')
        ->execute([$ids[0], $ids[1], 'accepted']);

    // ---- Communauté (classement vivant) ----
    $community = [
        ['Mamba_Striker', 118, 1480, 118, 96, 24],
        ['Lion_Gabon', 104, 1320, 104, 82, 34],
        ['Nina_Rush', 96, 1210, 96, 71, 43],
        ['OkouméKing', 84, 1080, 84, 66, 26],
        ['Ivinda_X', 72, 940, 72, 55, 33],
        ['WoleuNtem_44', 61, 800, 61, 44, 35],
    ];
    $cStmt = $pdo->prepare('INSERT INTO users (username,email,password,avatar,status,created_at) VALUES (?,?,?,?,?,?)');
    $wStmt = $pdo->prepare('INSERT INTO wallets (user_id,balance_available,balance_reserved) VALUES (?,?,0)');
    $pStmt = $pdo->prepare('INSERT INTO player_progress (user_id,total_xp,current_level) VALUES (?,?,?)');
    $sStmt = $pdo->prepare('INSERT INTO season_player_stats (season_id,user_id,games_played,victories,defeats,draws) VALUES (?,?,?,?,?,?)');
    foreach ($community as $i => [$u, $lvl, $xp, $played, $v, $d]) {
        $cStmt->execute([$u, strtolower(preg_replace('/[^a-z0-9]/i', '', $u)).'@makasi.local', password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT), ['v2','v3','v4','v6'][$i % 4], 'active', $now]);
        $uid = (int)$pdo->lastInsertId();
        $wStmt->execute([$uid, 50000]);
        $pStmt->execute([$uid, $xp, $lvl]);
        $sStmt->execute([$activeSeason, $uid, $played, $v, $d, max(0, $played - $v - $d)]);
    }
    foreach ($ids as $i => $uid) {
        [, , , , , $played, $v, , , , ] = $demo[$i];
        $sStmt->execute([$activeSeason, $uid, $played, $v, 0, 0]);
    }
    $sStmt->execute([$activeSeason, $botId, 150, 128, 14, 8]);
}

function level_from_xp(int $xp): int
{
    $level = 0;
    $total = 0;
    while ($total <= $xp && $level < 300) {
        $total += (int)max(1, round(2 + 75 * pow($level / 85, 1.1)));
        if ($total > $xp) break;
        $level++;
    }
    return $level;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Installation — MAKASI</title>
<style>
  :root { color-scheme: dark; }
  * { box-sizing: border-box; margin: 0; }
  body { min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif;
         background: radial-gradient(1200px 800px at 80% -10%, #2e1065, #0b0714 60%); color: #e9e4f5; padding: 24px; }
  .card { width: min(640px, 100%); background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.1);
          border-radius: 24px; padding: 40px; backdrop-filter: blur(14px); }
  h1 { font-size: 26px; margin-bottom: 8px; }
  h1 span { background: linear-gradient(90deg, #8b5cf6, #d946ef); -webkit-background-clip: text; background-clip: text; color: transparent; }
  p.lead { color: #a79fc0; margin-bottom: 24px; }
  .btn { display: inline-block; border: 0; cursor: pointer; font-weight: 700; font-size: 15px; padding: 14px 26px;
         border-radius: 14px; background: linear-gradient(90deg, #8b5cf6, #d946ef); color: #fff; text-decoration: none; }
  .ok { background: rgba(52,211,153,.12); border: 1px solid rgba(52,211,153,.4); color: #6ee7b7;
        padding: 16px 20px; border-radius: 14px; margin-bottom: 20px; line-height: 1.6; }
  .err { background: rgba(248,113,113,.1); border: 1px solid rgba(248,113,113,.4); color: #fca5a5;
         padding: 16px 20px; border-radius: 14px; margin-bottom: 20px; font-size: 14px; line-height: 1.6; word-break: break-word; }
  ul.hint { color: #a79fc0; font-size: 14px; line-height: 1.8; margin: 20px 0 28px; padding-left: 20px; }
  code { background: rgba(255,255,255,.08); padding: 2px 6px; border-radius: 6px; font-size: 13px; }
</style>
</head>
<body>
<div class="card">
  <h1>Installation de <span>MAKASI</span></h1>
  <p class="lead">Création de la base de données, des tables et des données initiales (jeux, files d'attente, saisons, comptes de démonstration).</p>

  <?php if ($done): ?>
    <div class="ok">
      ✅ Installation réussie ! La base <b><?= htmlspecialchars($config['db']['name']) ?></b> est prête.<br><br>
      Comptes de démonstration : <code>axel@demo.ga / demo1234</code> et <code>pamela@demo.ga / demo1234</code><br>
      (ouvrez deux navigateurs pour tester le matchmaking en direct, ou jouez contre Zéphyr, l'adversaire simulé)
    </div>
    <a class="btn" href="<?= htmlspecialchars(rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])),'/').'/index.php') ?>">Lancer la plateforme →</a>
  <?php else: ?>
    <?php foreach ($errors as $err): ?><div class="err">⚠️ <?= htmlspecialchars($err) ?></div><?php endforeach; ?>
    <?php if (!$errors): ?>
      <ul class="hint">
        <li>Vérifiez que WampServer est démarré (icône verte).</li>
        <li>MySQL doit tourner avec l'utilisateur <code>root</code> sans mot de passe (réglage par défaut de WAMP).</li>
        <li>Si votre MySQL a un mot de passe, modifiez <code>config/config.php</code>.</li>
      </ul>
    <?php endif; ?>
    <form method="post"><button class="btn" type="submit">🚀 Installer maintenant</button></form>
  <?php endif; ?>
</div>
</body>
</html>
