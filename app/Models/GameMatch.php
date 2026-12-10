<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** « Match » est un mot réservé en PHP 8 : le modèle des parties s'appelle GameMatch. */
final class GameMatch
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM matches WHERE id = ?', [$id]);
    }
}
