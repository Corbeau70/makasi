<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Contrat technique d'un jeu (CDC technique §3.3).
 * Chaque jeu fournit un moteur de règles qui respecte cette interface ;
 * le serveur reste seul responsable de la validité des actions et du résultat.
 */
interface GameEngineInterface
{
    /** Initialise une nouvelle partie et retourne l'état complet. */
    public function initialize(array $playerIds, array $options = []): array;

    /** @return array{ok: bool, error: ?string} */
    public function validateAction(array $state, int $userId, array $action): array;

    /** Applique une action déjà validée et retourne le nouvel état. */
    public function applyAction(array $state, int $userId, array $action): array;

    /** Représentation de l'état destinée aux clients. */
    public function getState(array $state, ?int $viewerId = null): array;

    public function checkResult(array $state): bool;

    /** @return array{result: string, winner_id: ?int} result = 'win' | 'draw' */
    public function getResult(array $state): array;
}
