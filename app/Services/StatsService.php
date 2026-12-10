<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Database, Util};

final class StatsService
{
    /** Met à jour les statistiques par jeu et saisonnières (après validation définitive d'une partie). */
    public static function record(int $userId, int $gameId, int $seasonId, string $result): void
    {
        $col = ['win' => 'victories', 'loss' => 'defeats', 'draw' => 'draws'][$result];
        $v = [$result === 'win' ? 1 : 0, $result === 'loss' ? 1 : 0, $result === 'draw' ? 1 : 0];
        Database::run(
            "INSERT INTO player_game_stats (user_id, game_id, games_played, victories, defeats, draws) VALUES (?, ?, 1, ?, ?, ?)
             ON DUPLICATE KEY UPDATE games_played = games_played + 1, {$col} = {$col} + 1",
            [$userId, $gameId, ...$v]
        );
        Database::run(
            "INSERT INTO season_player_stats (season_id, user_id, games_played, victories, defeats, draws) VALUES (?, ?, 1, ?, ?, ?)
             ON DUPLICATE KEY UPDATE games_played = games_played + 1, {$col} = {$col} + 1",
            [$seasonId, $userId, ...$v]
        );
    }

    public static function general(int $userId): array
    {
        $r = Database::one(
            'SELECT COALESCE(SUM(games_played),0) AS played, COALESCE(SUM(victories),0) AS wins,
                    COALESCE(SUM(defeats),0) AS losses, COALESCE(SUM(draws),0) AS draws
             FROM player_game_stats WHERE user_id = ?',
            [$userId]
        ) ?? ['played' => 0, 'wins' => 0, 'losses' => 0, 'draws' => 0];
        $r = array_map('intval', $r);
        $r['win_rate'] = Util::winRate($r['wins'], $r['played']);
        return $r;
    }

    public static function perGame(int $userId): array
    {
        $rows = Database::all(
            "SELECT g.id, g.name, g.slug, g.category, s.games_played AS played, s.victories AS wins, s.defeats AS losses, s.draws
             FROM games g LEFT JOIN player_game_stats s ON s.game_id = g.id AND s.user_id = ?
             WHERE g.status = 'active' ORDER BY g.name",
            [$userId]
        );
        foreach ($rows as &$r) {
            foreach (['played', 'wins', 'losses', 'draws'] as $k) {
                $r[$k] = (int) $r[$k];
            }
            $r['win_rate'] = Util::winRate($r['wins'], $r['played']);
        }
        return $rows;
    }

    public static function history(int $userId, int $page, int $perPage = 10): array
    {
        $total = (int) Database::val(
            "SELECT COUNT(*) FROM match_players mp JOIN matches m ON m.id = mp.match_id WHERE mp.user_id = ? AND m.status = 'finished'",
            [$userId]
        );
        $offset = ($page - 1) * $perPage;
        $rows = Database::all(
            "SELECT m.id AS match_id, m.finished_at, m.end_reason, g.name AS game_name, g.slug, q.name AS queue_name,
                    mp.result, mp.entry_amount, mp.reward_amount, mp.xp_earned,
                    ou.id AS opponent_id, ou.username AS opponent_name, ou.avatar AS opponent_avatar, ou.status AS opponent_status
             FROM match_players mp
             JOIN matches m ON m.id = mp.match_id
             JOIN games g ON g.id = m.game_id
             JOIN queues q ON q.id = m.queue_id
             LEFT JOIN match_players op ON op.match_id = m.id AND op.user_id <> mp.user_id
             LEFT JOIN users ou ON ou.id = op.user_id
             WHERE mp.user_id = ? AND m.status = 'finished'
             ORDER BY m.finished_at DESC, m.id DESC LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset,
            [$userId]
        );
        foreach ($rows as &$r) {
            if (($r['opponent_status'] ?? '') === 'deleted') {
                $r['opponent_name'] = 'Compte supprimé';
                $r['opponent_avatar'] = null;
            }
        }
        return ['rows' => $rows, 'total' => $total, 'pages' => max(1, (int) ceil($total / $perPage)), 'page' => $page];
    }
}
