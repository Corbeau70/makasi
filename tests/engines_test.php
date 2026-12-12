<?php
declare(strict_types=1);

/* Tests des moteurs Shi-Fu-Mi et Tik Tak Toe — exécution : php test_engines.php */

error_reporting(E_ALL);
$GLOBALS['config'] = [
    'gameplay' => [
        'turn_seconds' => 60,
        'turn_timeouts_forfeit' => 3,
        'shifumi_seconds' => 15,
    ],
];

spl_autoload_register(function (string $class): void {
    $map = ['Games\\' => __DIR__.'/../games/', 'App\\' => __DIR__.'/../app/'];
    foreach ($map as $prefix => $base) {
        if (str_starts_with($class, $prefix)) {
            $file = $base.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
            if (is_file($file)) { require $file; return; }
        }
    }
});

require __DIR__.'/../app/Core/helpers.php';

$failures = 0;
$checks = 0;
function check(bool $cond, string $label): void {
    global $failures, $checks;
    $checks++;
    if (!$cond) { $failures++; echo "  FAIL: $label\n"; }
    else { echo "  ok: $label\n"; }
}

/* ============ SHI-FU-MI ============ */
echo "SHI-FU-MI\n";
$e = new \Games\shifumi\GameEngine();
$p = [1, 2];

// Référentiel complet des duels
$expected = [
    ['rock', 'scissors', 1], ['paper', 'rock', 1], ['scissors', 'paper', 1],
    ['rock', 'paper', 2], ['paper', 'scissors', 2], ['scissors', 'rock', 2],
    ['rock', 'rock', 0], ['paper', 'paper', 0], ['scissors', 'scissors', 0],
];
foreach ($expected as [$a, $b, $winner]) {
    $s = $e->initialize($p);
    check($e->validateAction($s, 1, ['choice' => $a]), "siège 1 peut choisir $a");
    $s = $e->applyAction($s, 1, ['choice' => $a]);
    if ($winner !== 1) {
        // le siège 2 joue aussi si le duel ne se termine pas encore
        check(!$e->checkResult($s) || $b === $a, 'partie non terminée avant le 2e choix');
    }
    check($e->validateAction($s, 2, ['choice' => $b]), "siège 2 peut choisir $b");
    $s = $e->applyAction($s, 2, ['choice' => $b]);
    check($e->checkResult($s), "résultat déterminé ($a vs $b)");
    $res = $e->getResult($s);
    $winnerSeat = $res['winner_seat'] === null ? 0 : (int)$res['winner_seat'];
    check($winnerSeat === $winner, "$a vs $b => siège gagnant $winner");
    check($res['finished'] === true, 'partie terminée');
}

// Choix verrouillé : impossible de rejouer ou de changer
$s = $e->initialize($p);
$s = $e->applyAction($s, 1, ['choice' => 'rock']);
check($e->validateAction($s, 1, ['choice' => 'paper']) === false, 'choix verrouillé après validation');
check($e->validateAction($s, 1, ['choice' => 'rock']) === false, 'pas de second coup du même joueur');

// Coups invalides
check($e->validateAction($s, 2, ['choice' => 'bomb']) === false, 'coup inconnu refusé');
check($e->validateAction($s, 2, []) === false, 'coup absent refusé');

// Confidentialité : le choix adverse reste masqué pendant la phase de choix
$s = $e->initialize($p);
$s = $e->applyAction($s, 1, ['choice' => 'rock']);
$v1 = $e->getVisibleState($s, 1);
$v2 = $e->getVisibleState($s, 2);
check($v1['choices']['1'] === 'rock', 'siège 1 voit son propre choix');
check($v1['choices']['2'] === null, 'siège 1 ne voit pas le choix du siège 2');
check($v2['choices']['1'] === null, 'siège 2 ne voit PAS le choix du siège 1 avant révélation');
check($s['phase'] === 'choosing', 'toujours en phase de choix');

// Révélation simultanée après le second choix
$s = $e->applyAction($s, 2, ['choice' => 'scissors']);
check($s['phase'] === 'revealed', 'révélation après les deux choix');
$v = $e->getVisibleState($s, 2);
check($v['choices']['1'] === 'rock' && $v['choices']['2'] === 'scissors', 'après révélation, les deux choix sont visibles');
check($e->checkResult($s) && $e->getResult($s)['winner_seat'] === 1, 'pierre bat ciseaux après révélation');
$v = $e->getVisibleState($s, 2);
check($v['choices']['1'] === 'rock', 'après révélation, les deux choix sont visibles');

// Expiration : un seul a choisi => forfait ; aucun => égalité
$s = $e->initialize($p);
$s = $e->applyAction($s, 1, ['choice' => 'paper']);
$s['round_started_at'] = time() - 16;
check($e->isTurnExpired($s), 'délai détecté après 15 s');
$s = $e->enforceTimeout($s);
check($s['winner'] === 1 && $s['result'] === 'forfeit', 'choix unique => victoire par forfait');

$s = $e->initialize($p);
$s['round_started_at'] = time() - 16;
$s = $e->enforceTimeout($s);
check($s['winner'] === 0 && $s['result'] === 'draw', 'aucun choix => égalité');
check($e->checkResult($s), 'partie clôturée après expiration');

// Bot : joue immédiatement pendant la phase de choix, pas après
$s = $e->initialize($p);
$mv = $e->botMove($s, 2);
check(is_array($mv) && in_array($mv['choice'], ['rock', 'paper', 'scissors'], true), 'bot choisit un coup valide');
$s = $e->applyAction($s, 2, $mv);
check($e->botMove($s, 2) === null, 'bot ne rejoue pas');

/* ============ TIK TAK TOE ============ */
echo "TIK TAK TOE\n";
$t = new \Games\tictactoe\GameEngine();

// Victoire horizontale
$s = $t->initialize($p);
foreach ([[0,0],[1,0],[0,1],[1,1],[0,2]] as [$r, $c]) {
    $seat = (int)$s['turn'];
    check($t->validateAction($s, $seat, ['row' => $r, 'col' => $c]), "coup valide ($r,$c)");
    $s = $t->applyAction($s, $seat, ['row' => $r, 'col' => $c]);
}
check($t->checkResult($s) && $s['winner'] === 1, 'victoire horizontale siège 1');
check(count($s['win_cells']) === 3, '3 cases gagnantes surlignées');

// Victoire verticale (siège 2)
$s = $t->initialize($p);
foreach ([[0,0],[0,1],[1,0],[1,1],[2,0]] as $i => [$r, $c]) {
    $seat = (int)$s['turn'];
    $s = $t->applyAction($s, $seat, ['row' => $r, 'col' => $c]);
}
check($t->checkResult($s) && $s['winner'] === 1, 'victoire verticale');

// Victoire diagonale
$s = $t->initialize($p);
foreach ([[0,0],[0,1],[1,1],[1,0],[2,2]] as [$r, $c]) {
    $seat = (int)$s['turn'];
    $s = $t->applyAction($s, $seat, ['row' => $r, 'col' => $c]);
}
check($t->checkResult($s) && $s['winner'] === 1, 'victoire diagonale');

// Victoire diagonale inversée
$s = $t->initialize($p);
foreach ([[0,2],[0,1],[1,1],[1,0],[2,0]] as [$r, $c]) {
    $seat = (int)$s['turn'];
    $s = $t->applyAction($s, $seat, ['row' => $r, 'col' => $c]);
}
check($t->checkResult($s) && $s['winner'] === 1, 'victoire diagonale inversée');

// Match nul
$s = $t->initialize($p);
foreach ([[0,0],[1,1],[0,2],[0,1],[2,0],[1,0],[1,2],[2,2],[2,1]] as [$r, $c]) {
    $seat = (int)$s['turn'];
    if ($t->validateAction($s, $seat, ['row' => $r, 'col' => $c])) {
        $s = $t->applyAction($s, $seat, ['row' => $r, 'col' => $c]);
    }
}
check($t->checkResult($s) && $s['winner'] === 0 && $s['result'] === 'draw', 'match nul grille pleine');

// Case occupée refusée
$s = $t->initialize($p);
$s = $t->applyAction($s, 1, ['row' => 0, 'col' => 0]);
check($t->validateAction($s, 2, ['row' => 0, 'col' => 0]) === false, 'case occupée refusée');

// Hors tour refusé
check($t->validateAction($s, 1, ['row' => 1, 'col' => 1]) === false, 'hors tour refusé (siège 1)');
check($t->validateAction($s, 2, ['row' => 1, 'col' => 1]), 'siège 2 autorisé à son tour');

// Coups hors grille / malformés
check($t->validateAction($s, 2, ['row' => 3, 'col' => 0]) === false, 'ligne hors grille refusée');
check($t->validateAction($s, 2, ['row' => 0, 'col' => -1]) === false, 'colonne hors grille refusée');
check($t->validateAction($s, 2, ['row' => 0]) === false, 'coordonnée manquante refusée');
check($t->validateAction($s, 2, []) === false, 'action vide refusée');

// Partie terminée : plus aucun coup accepté
$s = $t->initialize($p);
foreach ([[0,0],[1,0],[0,1],[1,1],[0,2]] as [$r, $c]) {
    $s = $t->applyAction($s, (int)$s['turn'], ['row' => $r, 'col' => $c]);
}
check($t->validateAction($s, 2, ['row' => 1, 'col' => 2]) === false, 'aucun coup après victoire');
check($t->botMove($s, 2) === null, 'bot inactif après victoire');

// Chronomètre : passage de tour puis forfait après 3 dépassements du même joueur
$s = $t->initialize($p);
$s['turn_started_at'] = time() - 61;
$s = $t->enforceTimeout($s);
check($s['turn'] === 2, 'dépassement => passe au siège 2');
$s['turn_started_at'] = time() - 61;
$s = $t->enforceTimeout($s);
check($s['turn'] === 1, '2e dépassement => retour siège 1');
for ($i = 0; $i < 3; $i++) { $s['turn_started_at'] = time() - 61; $s = $t->enforceTimeout($s); }
check($s['winner'] === 2 && $s['result'] === 'forfeit', '3e dépassement du siège 1 => forfait, victoire siège 2');

// Bot : gagne si possible, bloque sinon
$s = $t->initialize($p);
$s = $t->applyAction($s, 1, ['row' => 0, 'col' => 0]);   // X
$s = $t->applyAction($s, 2, ['row' => 1, 'col' => 0]);   // O
$s = $t->applyAction($s, 1, ['row' => 0, 'col' => 1]);   // X — menace (0,2)
$mv = $t->botMove($s, 2);
check($mv === ['row' => 0, 'col' => 2], 'bot bloque la menace');

$s = $t->initialize($p);
$s = $t->applyAction($s, 1, ['row' => 1, 'col' => 1]);   // X centre
$s = $t->applyAction($s, 2, ['row' => 0, 'col' => 0]);   // O coin
$s = $t->applyAction($s, 1, ['row' => 2, 'col' => 2]);   // X
$mv = $t->botMove($s, 2);
check(is_array($mv), 'bot propose un coup');
$s = $t->applyAction($s, 2, $mv);
check($s['board'][0][2] === 2 || $s['board'][2][0] === 2, 'bot prend un coin disponible');

echo "\n$checks vérifications, $failures échec(s)\n";
exit($failures > 0 ? 1 : 0);
