<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Saisons et classements (RG-017, RG-018).
 * Une saison dure 25 jours ; la rotation est assurée à la volée
 * (remplace ici le traitement planifié du cahier des charges).
 */
class RankingService
{
    public static function currentSeason(): ?array
    {
        self::rotateIfNeeded();
        return Database::one('SELECT * FROM seasons WHERE status = "active" ORDER BY id DESC LIMIT 1');
    }

    public static function rotateIfNeeded(): void
    {
        Database::transaction(function () {
            $expired = Database::all(
                'SELECT * FROM seasons WHERE status = "active" AND ends_at <= NOW() FOR UPDATE');
            foreach ($expired as $s) {
                Database::update('seasons', ['status' => 'archived'], 'id = ?', [$s['id']]);
                $lastNumber = self::seasonNumber((string)$s['name']);
                Database::insert('seasons', [
                    'name'      => 'Saison '.$lastNumber,
                    'starts_at' => Database::now(),
                    'ends_at'   => date('Y-m-d H:i:s', time() + ((int)config('gameplay.season_days')) * 86400),
                    'status'    => 'active',
                ]);
            }
        });
    }

    private static function seasonNumber(string $name): int
    {
        if (preg_match('/(\d+)/', $name, $m)) {
            return (int)$m[1] + 1;
        }
        return 1;
    }

    public static function standings(int $seasonId, int $limit = 50): array
    {
        return Database::all(
            'SELECT s.*, u.username, u.avatar, p.current_level,
                    ROUND(IF(s.games_played > 0, s.victories / s.games_played * 100, 0), 1) AS winrate
             FROM season_player_stats s
             JOIN users u ON u.id = s.user_id
             JOIN player_progress p ON p.user_id = u.id
             WHERE s.season_id = ? AND s.games_played > 0 AND u.status = "active"
             ORDER BY s.victories DESC, winrate DESC, s.games_played DESC
             LIMIT ?', [$seasonId, $limit]);
    }

    public static function seasons(int $limit = 10): array
    {
        return Database::all(
            'SELECT * FROM seasons ORDER BY starts_at DESC LIMIT ?', [$limit]);
    }
}
