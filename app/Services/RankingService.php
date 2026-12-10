<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Config, Database, Util};

/**
 * Classements saisonniers (RG-017/018).
 * Classement : victoires, puis taux de victoire, puis nombre de parties (PA-003).
 */
final class RankingService
{
    private const ORDER = 's.victories DESC, (s.victories / NULLIF(s.games_played, 0)) DESC, s.games_played DESC, s.id ASC';

    /** Retourne la saison active et déclenche (une seule fois, idempotent) la bascule si elle est terminée. */
    public static function ensureActive(): array
    {
        $now = Util::now();
        $s = Database::one("SELECT * FROM seasons WHERE status = 'active' ORDER BY id DESC LIMIT 1");
        if ($s && $s['ends_at'] > $now) {
            return $s;
        }
        if (!Database::lock('duelo_season', 5)) {
            return $s ?? self::current();
        }
        try {
            $s = Database::one("SELECT * FROM seasons WHERE status = 'active' ORDER BY id DESC LIMIT 1");
            if ($s && $s['ends_at'] > $now) {
                return $s;
            }
            return Database::transaction(function () use ($s, $now) {
                $days = (int) Config::get('app.season_days', 25);
                $period = $days * 86400;
                if ($s) {
                    self::archive((int) $s['id']);
                    Database::run("UPDATE seasons SET status = 'archived' WHERE id = ?", [$s['id']]);
                    $prevEnd = Util::ts($s['ends_at']);
                    // Si plusieurs périodes se sont écoulées sans activité, on recale sur la période courante
                    $start = $prevEnd + (int) floor((time() - $prevEnd) / $period) * $period;
                } else {
                    $start = time();
                }
                $number = (int) Database::val('SELECT COUNT(*) FROM seasons') + 1;
                $startAt = gmdate('Y-m-d H:i:s', $start);
                $endAt = gmdate('Y-m-d H:i:s', $start + $period);
                $id = Database::insert(
                    "INSERT INTO seasons (name, starts_at, ends_at, status, created_at) VALUES (?, ?, ?, 'active', ?)",
                    ['Saison ' . $number, $startAt, $endAt, $now]
                );
                return Database::one('SELECT * FROM seasons WHERE id = ?', [$id]);
            });
        } finally {
            Database::unlock('duelo_season');
        }
    }

    public static function current(): array
    {
        return self::ensureActive();
    }

    /** Clôture : fige le rang final de chaque joueur de la saison. */
    private static function archive(int $seasonId): void
    {
        $rows = Database::all('SELECT s.id FROM season_player_stats s WHERE s.season_id = ? ORDER BY ' . self::ORDER, [$seasonId]);
        foreach ($rows as $i => $r) {
            Database::run('UPDATE season_player_stats SET final_rank = ? WHERE id = ?', [$i + 1, $r['id']]);
        }
    }

    public static function seasons(): array
    {
        $rows = Database::all('SELECT id, name, starts_at, ends_at, status FROM seasons ORDER BY id DESC');
        foreach ($rows as &$r) {
            $r['starts_at_ms'] = Util::ms($r['starts_at']);
            $r['ends_at_ms'] = Util::ms($r['ends_at']);
        }
        return $rows;
    }

    public static function season(int $id): ?array
    {
        return Database::one('SELECT * FROM seasons WHERE id = ?', [$id]);
    }

    public static function leaderboard(int $seasonId, int $limit = 50, int $offset = 0): array
    {
        $rows = Database::all(
            "SELECT s.user_id, u.username, u.avatar, u.status, p.current_level AS level,
                    s.games_played, s.victories, s.defeats, s.draws
             FROM season_player_stats s
             JOIN users u ON u.id = s.user_id
             JOIN player_progress p ON p.user_id = u.id
             WHERE s.season_id = ? AND s.games_played > 0 AND u.status = 'active'
             ORDER BY " . self::ORDER . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            [$seasonId]
        );
        foreach ($rows as $i => &$r) {
            $r['rank'] = $offset + $i + 1;
            $r['win_rate'] = Util::winRate((int) $r['victories'], (int) $r['games_played']);
        }
        return $rows;
    }

    public static function position(int $seasonId, int $userId): ?array
    {
        $me = Database::one('SELECT * FROM season_player_stats WHERE season_id = ? AND user_id = ?', [$seasonId, $userId]);
        if (!$me || (int) $me['games_played'] === 0) {
            return null;
        }
        $v = (int) $me['victories'];
        $g = (int) $me['games_played'];
        $ahead = (int) Database::val(
            'SELECT COUNT(*) FROM season_player_stats s JOIN users u ON u.id = s.user_id
             WHERE s.season_id = ? AND s.games_played > 0 AND u.status = \'active\' AND s.user_id <> ? AND (
                s.victories > ? OR (s.victories = ? AND (s.victories * ? > ? * s.games_played
                    OR (s.victories * ? = ? * s.games_played AND s.games_played > ?))))',
            [$seasonId, $userId, $v, $v, $g, $v, $g, $v, $g]
        );
        return [
            'rank'     => $ahead + 1,
            'victories' => $v,
            'played'   => $g,
            'defeats'  => (int) $me['defeats'],
            'draws'    => (int) $me['draws'],
            'win_rate' => Util::winRate($v, $g),
            'final_rank' => $me['final_rank'] !== null ? (int) $me['final_rank'] : null,
        ];
    }

    public static function totalPlayers(int $seasonId): int
    {
        return (int) Database::val('SELECT COUNT(*) FROM season_player_stats WHERE season_id = ? AND games_played > 0', [$seasonId]);
    }
}
