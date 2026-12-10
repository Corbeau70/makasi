<?php
declare(strict_types=1);

// Paramètres du module Puissance 4 (durées configurables par jeu — CDC fonctionnel §4.8.3)
return [
    'engine'       => \Games\Puissance4\GameEngine::class,
    'rows'         => 6,
    'cols'         => 7,
    'turn_seconds' => 30,          // chronomètre de tour
    'on_timeout'   => 'forfeit',   // forfait si le chronomètre expire (règle du jeu)
];
