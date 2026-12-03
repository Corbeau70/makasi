<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Files d'attente et matchmaking (RG-005 → RG-010, RG-024).
 * La création d'une partie est atomique : transactions + SELECT ... FOR UPDATE.
 */
class MatchmakingService
{
    public static function activeEntry(int $userId): ?array
    {
        return Database::one(
            'SELECT qe.*, q.name AS queue_name, q.min_level, q.entry_amount, q.game_id, g.name AS game_name
             FROM queue_entries qe
             JOIN queues q ON q.id = qe.queue_id
             JOIN games g ON g.id = q.game_id
             WHERE qe.user_id = ? AND qe.status = "searching"
             LIMIT 1', [$userId]);
    }

    public static function activeMatch(int $userId): ?array
    {
        return Database::one(
            'SELECT m.* FROM matches m
             JOIN match_players mp ON mp.match_id = m.id
             WHERE mp.user_id = ? AND m.status IN ("waiting","starting","playing")
             LIMIT 1', [$userId]);
    }

    /**
     * Inscrit le joueur dans une file : vérifications RG + réservation des Coins.
     * @return array{ok:bool,error?:string}
     */
    public static function join(array $user, int $queueId): array
    {
        $queue = Database::one(
            'SELECT q.*, g.name AS game_name, g.status AS game_status
             FROM queues q JOIN games g ON g.id = q.game_id
             WHERE q.id = ? AND q.status = "active"', [$queueId]);
        if (!$queue || $queue['game_status'] !== 'active') {
            return ['ok' => false, 'error' => 'File d\'attente indisponible.'];
        }
        if (self::activeEntry($user['id'])) {
            return ['ok' => false, 'error' => 'Vous êtes déjà inscrit dans une file d\'attente (RG-008).'];
        }
        if (self::activeMatch($user['id'])) {
            return ['ok' => false, 'error' => 'Vous êtes déjà dans une partie (RG-007).'];
        }
        if ((int)$user['current_level'] < (int)$queue['min_level']) {
            return ['ok' => false, 'error' => 'Niveau '.$queue['min_level'].' requis pour la file '.$queue['name'].'.'];
        }

        $entryId = Database::transaction(function () use ($user, $queue) {
            $wallet = WalletService::locked((int)$user['id']);
            $available = (int)$wallet['balance_available'];
            $amount = (int)$queue['entry_amount'];
            if ($available < $amount) {
                throw new \DomainException('Solde insuffisant : '.$amount.' Coins requis.');
            }
            $entryId = Database::insert('queue_entries', [
                'user_id' => $user['id'], 'queue_id' => $queue['id'],
                'status' => 'searching', 'reserved_amount' => $amount,
            ]);
            WalletService::reserve((int)$user['id'], $amount, $entryId);
            return $entryId;
        });

        $matchId = self::tryMatch($queueId);
        if (!$matchId && config('gameplay.bot_enabled')) {
            $matchId = self::tryBotMatch((int)$user['id'], $queueId);
        }
        return ['ok' => true, 'entry_id' => $entryId, 'match_id' => $matchId];
    }

    /** Annule la recherche et libère les Coins réservés (RG-010). */
    public static function cancel(int $userId): bool
    {
        return (bool)Database::transaction(function () use ($userId) {
            $entry = Database::one(
                'SELECT * FROM queue_entries WHERE user_id = ? AND status = "searching" FOR UPDATE',
                [$userId]);
            if (!$entry) return false;
            Database::update('queue_entries', ['status' => 'cancelled'], 'id = ?', [$entry['id']]);
            WalletService::release($userId, (int)$entry['reserved_amount'], (int)$entry['id']);
            return true;
        });
    }

    /**
     * Tente d'associer deux inscriptions compatibles (même file) et crée la partie.
     * Retourne l'identifiant de la partie créée, ou null.
     */
    public static function tryMatch(int $queueId): ?int
    {
        return Database::transaction(function () use ($queueId) {
            $entries = Database::run(
                'SELECT * FROM queue_entries
                 WHERE queue_id = ? AND status = "searching"
                 ORDER BY joined_at ASC
                 LIMIT 2 FOR UPDATE', [$queueId])->fetchAll();

            if (count($entries) < 2) return null;

            $queue = Database::one('SELECT * FROM queues WHERE id = ? FOR UPDATE', [$queueId]);
            $matchId = self::createMatch((int)$queue['game_id'], $queueId,
                [(int)$entries[0]['user_id'], (int)$entries[1]['user_id']],
                (int)$queue['entry_amount']);

            foreach ($entries as $e) {
                Database::update('queue_entries', ['status' => 'matched'], 'id = ?', [$e['id']]);
            }
            return $matchId;
        });
    }

    /**
     * Adversaire simulé : après un délai d'attente, associe le joueur au bot
     * afin que le parcours complet (partie → résultats → revanche) soit
     * testable en solo. Désactivable via la configuration.
     */
    public static function tryBotMatch(int $userId, int $queueId): ?int
    {
        $after = (int)config('gameplay.bot_after_seconds');
        if ($after < 0) return null;

        return Database::transaction(function () use ($userId, $queueId, $after) {
            $entry = Database::one(
                'SELECT * FROM queue_entries
                 WHERE user_id = ? AND queue_id = ? AND status = "searching" FOR UPDATE',
                [$userId, $queueId]);
            if (!$entry) return null;

            $waited = time() - strtotime($entry['joined_at']);
            if ($waited < $after) return null;

            $bot = Database::one(
                'SELECT u.id FROM users u WHERE u.email = "bot@makasi.local" AND u.status = "active"');
            if (!$bot || (int)$bot['id'] === $userId) return null;

            $queue = Database::one('SELECT * FROM queues WHERE id = ? FOR UPDATE', [$queueId]);
            $matchId = self::createMatch((int)$queue['game_id'], $queueId,
                [$userId, (int)$bot['id']], (int)$queue['entry_amount'], true);
            Database::update('queue_entries', ['status' => 'matched'], 'id = ?', [$entry['id']]);
            return $matchId;
        });
    }

    /** Crée une partie + participants + état initial + engagements. */
    public static function createMatch(int $gameId, int $queueId, array $playerIds, int $entryAmount, bool $isBot = false): int
    {
        $season = RankingService::currentSeason();
        $total = $entryAmount * 2;

        $matchId = Database::insert('matches', [
            'game_id' => $gameId, 'queue_id' => $queueId,
            'season_id' => $season ? (int)$season['id'] : null,
            'status' => 'playing',
            'total_reward' => $total,
            'is_bot' => $isBot ? 1 : 0,
            'started_at' => Database::now(),
        ]);

        foreach (array_values($playerIds) as $i => $pid) {
            Database::insert('match_players', [
                'match_id' => $matchId, 'user_id' => $pid,
                'seat' => $i + 1, 'entry_amount' => $entryAmount,
            ]);
            WalletService::engage($pid, $entryAmount, $matchId);
        }

        $engine = self::engineForGame($gameId);
        $state = $engine ? $engine->initialize(array_values($playerIds)) : [];
        Database::insert('match_states', [
            'match_id' => $matchId,
            'state_data' => json_encode($state, JSON_UNESCAPED_UNICODE),
            'current_turn_user_id' => $playerIds[0],
            'version' => 1,
        ]);

        return $matchId;
    }

    public static function engineForGame(int $gameId): ?object
    {
        $game = Database::one('SELECT module_path FROM games WHERE id = ?', [$gameId]);
        return $game ? GameRegistry::engine($game['module_path']) : null;
    }
}
