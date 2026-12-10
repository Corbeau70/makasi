<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Game
{
    public static function all(): array
    {
        return Database::all('SELECT * FROM games ORDER BY (status = \'active\') DESC, category, name');
    }

    public static function bySlug(string $slug): ?array
    {
        return Database::one('SELECT * FROM games WHERE slug = ?', [$slug]);
    }

    public static function search(string $q): array
    {
        $like = '%' . addcslashes(trim($q), '%_\\') . '%';
        return Database::all('SELECT * FROM games WHERE name LIKE ? ORDER BY (status = \'active\') DESC, name LIMIT 30', [$like]);
    }

    /** Files d'une partie, avec l'état de verrouillage pour un joueur donné. */
    public static function queues(int $gameId, ?array $player = null): array
    {
        $rows = Database::all("SELECT * FROM queues WHERE game_id = ? AND status = 'active' ORDER BY min_level, entry_amount", [$gameId]);
        $balance = $player ? (int) Database::val('SELECT balance_available FROM wallets WHERE user_id = ?', [$player['id']]) : 0;
        $level = $player ? (int) $player['current_level'] : null;
        foreach ($rows as &$q) {
            $q['id'] = (int) $q['id'];
            $q['min_level'] = (int) $q['min_level'];
            $q['entry_amount'] = (int) $q['entry_amount'];
            $q['locked'] = $player ? $level < $q['min_level'] : false;
            $q['affordable'] = $player ? $balance >= $q['entry_amount'] : false;
            $q['levels_missing'] = $player ? max(0, $q['min_level'] - $level) : null;
        }
        return $rows;
    }

    public static function format(array $g): array
    {
        return [
            'id' => (int) $g['id'], 'name' => $g['name'], 'slug' => $g['slug'], 'description' => $g['description'],
            'category' => $g['category'], 'min_players' => (int) $g['min_players'], 'max_players' => (int) $g['max_players'],
            'average_duration' => (int) $g['average_duration'], 'status' => $g['status'],
        ];
    }
}
