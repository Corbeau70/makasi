<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Queue
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM queues WHERE id = ?', [$id]);
    }

    /** Aperçu public des files (page d'accueil visiteurs). */
    public static function ladder(string $gameSlug): array
    {
        return Database::all(
            "SELECT q.name, q.min_level, q.entry_amount FROM queues q JOIN games g ON g.id = q.game_id
             WHERE g.slug = ? AND q.status = 'active' ORDER BY q.min_level",
            [$gameSlug]
        );
    }
}
