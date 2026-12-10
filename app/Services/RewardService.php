<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Database, Util};

/**
 * Règlement d'une partie — atomique et idempotent :
 *  - une seule distribution (verrou de la partie + statut + références uniques),
 *  - Coins, XP, statistiques et statistiques saisonnières mis à jour dans la même transaction.
 */
final class RewardService
{
    /**
     * @param string $outcome 'win' (victoire normale) | 'draw' | 'forfeit' (abandon, expiration, déconnexion)
     */
    public static function settle(int $matchId, string $outcome, ?int $winnerId, string $reason): void
    {
        Database::transaction(function () use ($matchId, $outcome, $winnerId, $reason) {
            $m = Database::one('SELECT * FROM matches WHERE id = ? FOR UPDATE', [$matchId]);
            if (!$m || !in_array($m['status'], ['starting', 'playing'], true)) {
                return null;   // déjà réglée : aucune seconde distribution possible (RG-022)
            }
            $players = Database::all('SELECT * FROM match_players WHERE match_id = ? ORDER BY user_id FOR UPDATE', [$matchId]);
            $total = (int) $m['total_reward'];
            $ids = [];

            foreach ($players as $p) {
                $uid = (int) $p['user_id'];
                $ids[] = $uid;
                if ($outcome === 'draw') {
                    $res = 'draw';
                    $coins = (int) $p['entry_amount'];
                    WalletService::credit($uid, $coins, 'match_refund', "refund:{$matchId}:{$uid}", $matchId);
                } elseif ($uid === $winnerId) {
                    $res = 'win';
                    $coins = $total;
                    WalletService::credit($uid, $coins, 'match_reward', "reward:{$matchId}:{$uid}", $matchId);
                } else {
                    $res = 'loss';
                    $coins = 0;
                }
                $xp = ExperienceService::award($uid, $res);
                Database::run(
                    'UPDATE match_players SET result = ?, xp_earned = ?, reward_amount = ? WHERE id = ?',
                    [$res, $xp['xp'], $coins, $p['id']]
                );
                StatsService::record($uid, (int) $m['game_id'], (int) $m['season_id'], $res);
            }

            $storedResult = $outcome === 'draw' ? 'draw' : ($outcome === 'win' ? 'win' : 'forfeit');
            Database::run(
                "UPDATE matches SET status = 'finished', winner_id = ?, result = ?, end_reason = ?, finished_at = ? WHERE id = ?",
                [$outcome === 'draw' ? null : $winnerId, $storedResult, $reason, Util::now(), $matchId]
            );
            Database::run('UPDATE match_states SET current_turn_user_id = NULL, version = version + 1, updated_at = ? WHERE match_id = ?', [Util::now(), $matchId]);

            EventService::emit($ids, 'game:finished', ['match_id' => $matchId]);
            EventService::emit($ids, 'wallet:updated', []);
            return true;
        });
    }
}
