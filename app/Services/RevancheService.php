<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Config, Database, HttpException, Util};

/**
 * Revanche : 6 secondes pour la demander après la fin de la partie (RG-019),
 * puis 6 secondes à l'adversaire pour répondre. Les délais sont contrôlés côté serveur.
 */
final class RevancheService
{
    public static function info(array $match, int $viewerId): array
    {
        $secs = (int) Config::get('app.rematch_seconds', 6);
        $r = Database::one('SELECT * FROM rematches WHERE original_match_id = ? ORDER BY id DESC LIMIT 1', [$match['id']]);
        return [
            'request_until_ms' => (Util::ts($match['finished_at']) + $secs) * 1000,
            'rematch' => $r ? [
                'id'           => (int) $r['id'],
                'requester_id' => (int) $r['requester_id'],
                'status'       => $r['status'],
                'expires_at_ms' => Util::ms($r['expires_at']),
                'new_match_id' => $r['new_match_id'] ? (int) $r['new_match_id'] : null,
            ] : null,
        ];
    }

    public static function request(int $matchId, int $userId): array
    {
        self::expireStale();
        $secs = (int) Config::get('app.rematch_seconds', 6);

        $accepted = null;
        $payload = Database::transaction(function () use ($matchId, $userId, $secs, &$accepted) {
            $m = Database::one('SELECT * FROM matches WHERE id = ? FOR UPDATE', [$matchId]);
            if (!$m || $m['status'] !== 'finished') {
                throw new HttpException(409, "La partie n'est pas terminée.", 'not_finished');
            }
            $opp = (int) Database::val('SELECT user_id FROM match_players WHERE match_id = ? AND user_id <> ? LIMIT 1', [$matchId, $userId]);
            if (!$opp || !Database::val('SELECT 1 FROM match_players WHERE match_id = ? AND user_id = ?', [$matchId, $userId])) {
                throw new HttpException(403, 'Vous ne participez pas à cette partie.', 'forbidden');
            }
            // 1 s de tolérance réseau sur le délai de 6 secondes
            if (time() > Util::ts($m['finished_at']) + $secs + 1) {
                throw new HttpException(409, 'Le délai pour demander une revanche est écoulé.', 'rematch_expired');
            }
            $last = Database::one('SELECT * FROM rematches WHERE original_match_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE', [$matchId]);
            if ($last && $last['status'] === 'accepted') {
                throw new HttpException(409, 'La revanche est déjà lancée.', 'rematch_done');
            }
            if ($last && $last['status'] === 'pending' && Util::ts($last['expires_at']) >= time()) {
                if ((int) $last['requester_id'] === $userId) {
                    return ['id' => (int) $last['id'], 'status' => 'pending'];
                }
                $accepted = (int) $last['id'];   // l'adversaire avait déjà demandé : accord mutuel
                return ['id' => (int) $last['id'], 'status' => 'accepting'];
            }
            if ($last && in_array($last['status'], ['rejected', 'cancelled'], true)) {
                throw new HttpException(409, 'La revanche a été refusée ou annulée.', 'rematch_closed');
            }
            $id = Database::insert(
                "INSERT INTO rematches (original_match_id, requester_id, opponent_id, status, expires_at, created_at)
                 VALUES (?, ?, ?, 'pending', ?, ?)",
                [$matchId, $userId, $opp, Util::after($secs), Util::now()]
            );
            $name = (string) Database::val('SELECT username FROM users WHERE id = ?', [$userId]);
            EventService::emit($opp, 'rematch:requested', [
                'rematch_id' => $id, 'match_id' => $matchId, 'requester' => $name,
                'expires_at_ms' => Util::ms(Util::after($secs)),
            ]);
            return ['id' => $id, 'status' => 'pending'];
        });

        if ($accepted) {
            return self::accept($accepted, $userId);
        }
        return $payload;
    }

    public static function accept(int $rematchId, int $userId): array
    {
        try {
            $result = Database::transaction(function () use ($rematchId, $userId) {
                $r = Database::one('SELECT * FROM rematches WHERE id = ? FOR UPDATE', [$rematchId]);
                if (!$r) {
                    throw new HttpException(404, 'Revanche introuvable.', 'not_found');
                }
                // L'accord peut venir de l'adversaire (popup) ou du demandeur (clic croisé)
                if (!in_array($userId, [(int) $r['opponent_id'], (int) $r['requester_id']], true)) {
                    throw new HttpException(403, 'Accès interdit.', 'forbidden');
                }
                if ($r['status'] !== 'pending') {
                    throw new HttpException(409, "Cette revanche n'est plus disponible.", 'rematch_closed');
                }
                if (Util::ts($r['expires_at']) < time()) {
                    Database::run("UPDATE rematches SET status = 'expired' WHERE id = ?", [$rematchId]);
                    return ['expired' => true, 'users' => [(int) $r['requester_id'], (int) $r['opponent_id']]];
                }
                $m = Database::one('SELECT queue_id FROM matches WHERE id = ?', [$r['original_match_id']]);
                $queue = MatchmakingService::queue((int) $m['queue_id']);
                // Soldes et disponibilité des deux joueurs revérifiés (§4.10.3)
                foreach ([(int) $r['requester_id'], (int) $r['opponent_id']] as $uid) {
                    $name = $uid === $userId ? null : (string) Database::val('SELECT username FROM users WHERE id = ?', [$uid]);
                    MatchmakingService::assertEligible($uid, $queue, $name);
                }
                $newId = GameService::createMatch((int) $m['queue_id'], [(int) $r['requester_id'], (int) $r['opponent_id']], false);
                Database::run("UPDATE rematches SET status = 'accepted', new_match_id = ? WHERE id = ?", [$newId, $rematchId]);
                return ['expired' => false, 'match_id' => $newId, 'users' => [(int) $r['requester_id'], (int) $r['opponent_id']]];
            });
        } catch (HttpException $e) {
            if (in_array($e->errorCode, ['insufficient_funds', 'in_match', 'in_queue', 'level_required', 'disabled', 'inactive', 'queue_unavailable'], true)) {
                $r = Database::one('SELECT requester_id, opponent_id FROM rematches WHERE id = ?', [$rematchId]);
                Database::run("UPDATE rematches SET status = 'cancelled' WHERE id = ? AND status = 'pending'", [$rematchId]);
                if ($r) {
                    EventService::emit([(int) $r['requester_id'], (int) $r['opponent_id']], 'rematch:cancelled', ['rematch_id' => $rematchId, 'reason' => $e->getMessage()]);
                }
            }
            throw $e;
        }

        if ($result['expired']) {
            EventService::emit($result['users'], 'rematch:expired', ['rematch_id' => $rematchId]);
            throw new HttpException(409, 'La demande de revanche a expiré.', 'rematch_expired');
        }
        EventService::emit($result['users'], 'rematch:accepted', ['rematch_id' => $rematchId]);
        EventService::emit($result['users'], 'rematch:created', ['rematch_id' => $rematchId, 'match_id' => $result['match_id']]);
        EventService::emit($result['users'], 'match:found', ['match_id' => $result['match_id']]);
        return ['id' => $rematchId, 'status' => 'accepted', 'match_id' => $result['match_id']];
    }

    public static function reject(int $rematchId, int $userId): array
    {
        $r = Database::one('SELECT * FROM rematches WHERE id = ?', [$rematchId]);
        if (!$r) {
            throw new HttpException(404, 'Revanche introuvable.', 'not_found');
        }
        if ((int) $r['opponent_id'] !== $userId) {
            throw new HttpException(403, 'Accès interdit.', 'forbidden');
        }
        $n = Database::run("UPDATE rematches SET status = 'rejected' WHERE id = ? AND status = 'pending'", [$rematchId]);
        if ($n) {
            EventService::emit((int) $r['requester_id'], 'rematch:rejected', ['rematch_id' => $rematchId]);
        }
        return ['id' => $rematchId, 'status' => 'rejected'];
    }

    /** Une demande expirée ne pourra jamais être acceptée ultérieurement. */
    public static function expireStale(): void
    {
        $rows = Database::all("SELECT id, requester_id, opponent_id FROM rematches WHERE status = 'pending' AND expires_at < ? LIMIT 50", [Util::now()]);
        foreach ($rows as $r) {
            if (Database::run("UPDATE rematches SET status = 'expired' WHERE id = ? AND status = 'pending'", [$r['id']])) {
                EventService::emit([(int) $r['requester_id'], (int) $r['opponent_id']], 'rematch:expired', ['rematch_id' => (int) $r['id']]);
            }
        }
    }
}
