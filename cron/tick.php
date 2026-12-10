<?php
declare(strict_types=1);

/**
 * Tâche planifiée (CLI) : minuteurs de parties, files expirées, revanches, invitations, bascule de saison.
 * Idempotente — peut être relancée à volonté.
 *
 * WampServer / Windows (planificateur de tâches, toutes les minutes) :
 *   C:\wamp64\bin\php\php8.x.x\php.exe C:\wamp64\www\plateforme\cron\tick.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI uniquement');
}
require dirname(__DIR__) . '/app/bootstrap.php';

$r = App\Services\GameService::tickAll();
$season = App\Services\RankingService::current();
echo '[' . gmdate('c') . '] parties vérifiées : ' . $r['matches_checked'] . ' — ' . $season['name'] . " (fin {$season['ends_at']} UTC)\n";
