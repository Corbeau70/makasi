<?php
declare(strict_types=1);

use App\Controllers\{PageController, ProfileController};
use App\Core\Router;

return function (Router $r): void {
    $r->get('/', [PageController::class, 'home']);
    $r->get('/connexion', [PageController::class, 'login'], ['guest']);
    $r->get('/inscription', [PageController::class, 'register'], ['guest']);
    $r->get('/verification/{token}', [PageController::class, 'verifyEmail']);
    $r->get('/conditions', [PageController::class, 'conditions']);
    $r->get('/jeux/{slug}', [PageController::class, 'game']);

    $r->get('/boutique', [PageController::class, 'shop'], ['auth']);
    $r->get('/portefeuille', [PageController::class, 'wallet'], ['auth']);
    $r->get('/social', [PageController::class, 'social'], ['auth']);
    $r->get('/classement', [PageController::class, 'ranking'], ['auth']);
    $r->get('/classement/saison/{id:\d+}', [PageController::class, 'ranking'], ['auth']);
    $r->get('/parametres', [PageController::class, 'settings'], ['auth']);
    $r->get('/profil', [ProfileController::class, 'me'], ['auth']);
    $r->get('/joueur/{id:\d+}', [ProfileController::class, 'show'], ['auth']);
    $r->get('/partie/{id:\d+}', [PageController::class, 'play'], ['auth']);
};
