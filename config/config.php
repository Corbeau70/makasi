<?php
declare(strict_types=1);

/**
 * Configuration générale de la plateforme MAKASI.
 * À adapter selon votre environnement (WampServer par défaut).
 */

return [
    'app' => [
        'name'          => 'MAKASI',
        'tagline'       => 'Arène de jeux de société en ligne',
        'locale'        => 'fr',
        'timezone'      => 'Africa/Libreville',
        'debug'         => true,
        // Mettre à false si les URLs propres ne fonctionnent pas (rewrite WAMP)
        'rewrite'       => true,
    ],

    'db' => [
        'host'     => getenv('MAKASI_DB_HOST') ?: '127.0.0.1',
        'port'     => getenv('MAKASI_DB_PORT') ?: '3306',
        'name'     => getenv('MAKASI_DB_NAME') ?: 'makasi_db',
        'user'     => getenv('MAKASI_DB_USER') ?: 'root',
        'password' => getenv('MAKASI_DB_PASS') !== false ? getenv('MAKASI_DB_PASS') : '',
        'charset'  => 'utf8mb4',
    ],

    'economy' => [
        // Taux de conversion boutique : 1 FCFA = 17 Coins (RG-004)
        'coins_per_xaf'   => 17,
        'min_purchase'    => 100,        // FCFA
        'max_purchase'    => 1000000,    // FCFA
    ],

    'gameplay' => [
        'season_days'      => 25,   // RG-017
        'rematch_seconds'  => 6,    // RG-019
        'invitation_seconds' => 120,
        'xp' => ['loss' => 1, 'draw' => 3, 'win' => 5],  // RG-013/014/015
        // Adversaire simulé : permet de tester tout le parcours en solo.
        // 0 = désactivé (matchmaking uniquement entre vrais joueurs).
        'bot_enabled'       => true,
        'bot_after_seconds' => 10,
        'turn_seconds'      => 60,        // chronomètre de tour Puissance 4 / Tik Tak Toe
        'turn_timeouts_forfeit' => 3,     // abandons consécutifs avant forfait
        'shifumi_seconds'   => 15,        // délai de choix simultané Shi-Fu-Mi
    ],

    'payments' => [
        // Simulation locale : le paiement est confirmé automatiquement
        // après ce délai (à remplacer par un vrai prestataire plus tard).
        'simulation_confirm_seconds' => 4,
        'providers' => [
            'airtel_money' => ['label' => 'Airtel Money', 'ussd' => '*144#', 'color' => '#e11d48'],
            'moov_money'   => ['label' => 'Moov Money',   'ussd' => '*155#', 'color' => '#f59e0b'],
        ],
    ],
];
