<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Résultats, récompenses, XP et statistiques (RG-011 → RG-016, RG-022).
 * Un seul appel effet de bord par partie : le statut "finished" est verrouillé.
 */
class RewardService
{
    /**
     * Clôture une partie et distribue Coins + XP + statistiques.
     * @param string $result 'win' | 'draw' | 'forfeit'
     * @param int|null $winnerId obligatoire si $result = win|forfeit
     */
    public static function settle(int $matchId, string $result, ?int $winnerId = null): array
    {
        return Database::transaction(function () use ($matchId, $result, $winnerId) {
            $match = Database::one('SELECT * FROM matches WHERE id = ? FOR UPDATE', [$matchId]);
            if (!$match) throw new \RuntimeException('Partie introuvable.');
            if ($match['status'] === 'finished') {
                return ['already' => true, 'winner_id' => $match['winner_id'] ? (int)$match['winner_id'] : null, 'result' => $match['result']];
            }

            $players = Database::all(
                'SELECT mp.*, u.username, u.avatar
                 FROM match_players mp JOIN users u ON u.id = mp.user_id
                 WHERE mp.match_id = ? ORDER BY mp.seat', [$matchId]);

            $entry = (int)($players[0]['entry_amount'] ?? 0);
            $total = $entry * count($players);
            $xpConfig = config('gameplay.xp');
            $winnerId = $winnerId ? (int)$winnerId : null;

            foreach ($players as $p) {
                $pid = (int)$p['user_id'];
                if ($result === 'draw') {
                    $playerResult = 'draw';
                    $xp = (int)$xpConfig['draw'];
                    WalletService::credit($pid, $entry, 'match_refund', 'refunded', $matchId);
                } elseif ($winnerId !== null && $pid === $winnerId) {
                    $playerResult = 'win';
                    $xp = (int)$xpConfig['win'];
                    WalletService::credit($pid, $total, 'match_reward', 'won', $matchId);
                } else {
                    $playerResult = 'loss';
                    $xp = (int)$xpConfig['loss'];
                }

                $updated = Database::run(
                    'UPDATE match_players SET result = ?, xp_earned = ? WHERE id = ? AND result IS NULL',
                    [$playerResult, $xp, $p['id']]);
                if ($updated->rowCount() === 0) {
                    continue; // XP déjà attribué pour ce joueur (RG-016)
                }

                [$newLevel, $oldLevel] = ExperienceService::award($pid, $xp);
                if ($newLevel > $oldLevel) {
                    NotificationService::push($pid, 'level',
                        'Niveau '.$newLevel.' atteint !',
                        'Nouvelles files d\'attente peuvent être disponibles. Consultez la page du jeu.',
                        'jeu/puissance4');
                }
                self::bumpStats($pid, (int)$match['game_id'], $match['season_id'] ? (int)$match['season_id'] : null, $playerResult);
            }

            Database::run(
                'UPDATE matches SET status = "finished", result = ?, winner_id = ?, total_reward = ?, finished_at = ? WHERE id = ?',
                [$result, $winnerId, $total, Database::now(), $matchId]);

            foreach ($players as $p) {
                $isWinner = $winnerId !== null && (int)$p['user_id'] === $winnerId;
                if ($result === 'draw') {
                    NotificationService::push((int)$p['user_id'], 'match',
                        'Match nul — engagement remboursé', 'Votre engagement de '.coins($entry).' Coins vous a été restitué.', 'portefeuille');
                } elseif ($isWinner) {
                    NotificationService::push((int)$p['user_id'], 'match',
                        'Victoire ! +'.coins($total).' Coins', 'Vous remportez la totalité des engagements de la partie.', 'portefeuille');
                } else {
                    NotificationService::push((int)$p['user_id'], 'match',
                        'Défaite', 'Votre engagement de '.coins($entry).' Coins est perdu. +'.($result === 'forfeit' ? (int)$xpConfig['loss'] : (int)$xpConfig['loss']).' XP d\'expérience.');
                }
            }

            return ['already' => false, 'winner_id' => $winnerId, 'result' => $result, 'total' => $total];
        });
    }

    private static function bumpStats(int $userId, int $gameId, ?int $seasonId, string $result): void
    {
        $col = match ($result) { 'win' => 'victories', 'loss' => 'defeats', default => 'draws' };
        $sql = 'INSERT INTO player_game_stats (user_id, game_id, games_played, '.$col.')
                VALUES (?, ?, 1, 1)
                ON DUPLICATE KEY UPDATE games_played = games_played + 1, '.$col.' = '.$col.' + 1';
        Database::run($sql, [$userId, $gameId]);

        if ($seasonId) {
            $sql = 'INSERT INTO season_player_stats (season_id, user_id, games_played, '.$col.')
                    VALUES (?, ?, 1, 1)
                    ON DUPLICATE KEY UPDATE games_played = games_played + 1, '.$col.' = '.$col.' + 1';
            Database::run($sql, [$seasonId, $userId]);
        }
    }
}
