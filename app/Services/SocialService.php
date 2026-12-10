<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Config, Database, HttpException, Util};

/** Amis, messagerie et invitations à jouer (CDC fonctionnel §4.12). */
final class SocialService
{
    private static function pairKey(int $a, int $b): string
    {
        return min($a, $b) . '-' . max($a, $b);
    }

    public static function areFriends(int $a, int $b): bool
    {
        return (bool) Database::val("SELECT 1 FROM friendships WHERE pair_key = ? AND status = 'accepted'", [self::pairKey($a, $b)]);
    }

    private static function userRow(int $id): array
    {
        $u = Database::one("SELECT id, username, avatar FROM users WHERE id = ? AND status = 'active'", [$id]);
        if (!$u) {
            throw new HttpException(404, 'Joueur introuvable.', 'not_found');
        }
        return $u;
    }

    private static function presence(array $r): string
    {
        if ((int) $r['in_game']) {
            return 'in_game';
        }
        if ((int) $r['waiting']) {
            return 'waiting';
        }
        $seen = $r['last_seen_at'] ? Util::ts($r['last_seen_at']) : 0;
        return $seen > time() - (int) Config::get('app.presence_seconds', 60) ? 'online' : 'offline';
    }

    private static function card(array $r): array
    {
        return [
            'id'         => (int) $r['id'],
            'username'   => $r['username'],
            'avatar_url' => avatar_url($r['avatar'] ?? null),
            'hue'        => hue_of($r['username']),
            'level'      => isset($r['current_level']) ? (int) $r['current_level'] : null,
        ];
    }

    public static function search(int $me, string $q): array
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) {
            return [];
        }
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $rows = Database::all(
            "SELECT u.id, u.username, u.avatar, p.current_level,
                    (SELECT f.status FROM friendships f WHERE f.pair_key = CONCAT(LEAST(u.id, CAST(? AS UNSIGNED)), '-', GREATEST(u.id, CAST(? AS UNSIGNED)))) AS rel,
                    (SELECT f.requester_id FROM friendships f WHERE f.pair_key = CONCAT(LEAST(u.id, CAST(? AS UNSIGNED)), '-', GREATEST(u.id, CAST(? AS UNSIGNED)))) AS rel_requester
             FROM users u JOIN player_progress p ON p.user_id = u.id
             WHERE u.status = 'active' AND u.id <> ? AND u.username LIKE ?
             ORDER BY u.username LIMIT 15",
            [$me, $me, $me, $me, $me, $like]
        );
        return array_map(function ($r) use ($me) {
            $rel = 'none';
            if ($r['rel'] === 'accepted') {
                $rel = 'friend';
            } elseif ($r['rel'] === 'pending') {
                $rel = ((int) $r['rel_requester'] === $me) ? 'sent' : 'received';
            }
            return self::card($r) + ['relation' => $rel];
        }, $rows);
    }

    public static function sendRequest(int $me, int $targetId): string
    {
        if ($targetId === $me) {
            throw new HttpException(422, 'Vous ne pouvez pas vous ajouter vous-même.', 'validation');
        }
        $target = self::userRow($targetId);
        $key = self::pairKey($me, $targetId);
        $outcome = Database::transaction(function () use ($me, $targetId, $key) {
            $f = Database::one('SELECT * FROM friendships WHERE pair_key = ? FOR UPDATE', [$key]);
            $now = Util::now();
            if ($f) {
                if ($f['status'] === 'accepted') {
                    throw new HttpException(409, 'Vous êtes déjà amis.', 'already_friends');
                }
                if ($f['status'] === 'pending') {
                    if ((int) $f['requester_id'] === $me) {
                        throw new HttpException(409, "Demande déjà envoyée.", 'already_sent');
                    }
                    Database::run("UPDATE friendships SET status = 'accepted', updated_at = ? WHERE id = ?", [$now, $f['id']]);
                    return 'accepted';
                }
                Database::run("UPDATE friendships SET requester_id = ?, receiver_id = ?, status = 'pending', updated_at = ? WHERE id = ?", [$me, $targetId, $now, $f['id']]);
                return 'pending';
            }
            Database::run(
                "INSERT INTO friendships (requester_id, receiver_id, pair_key, status, created_at, updated_at) VALUES (?, ?, ?, 'pending', ?, ?)",
                [$me, $targetId, $key, $now, $now]
            );
            return 'pending';
        });
        $myName = (string) Database::val('SELECT username FROM users WHERE id = ?', [$me]);
        if ($outcome === 'accepted') {
            EventService::emit([$me, $targetId], 'friend:accepted', []);
            NotificationService::create($targetId, 'friend', 'Nouvel ami', $myName . ' est maintenant votre ami.', url('social'));
        } else {
            EventService::emit($targetId, 'friend:request', ['from' => $myName]);
            NotificationService::create($targetId, 'friend', "Demande d'ami", $myName . ' souhaite vous ajouter.', url('social') . '#demandes');
        }
        return $outcome;
    }

    public static function requests(int $me): array
    {
        $rows = Database::all(
            "SELECT f.id AS request_id, u.id, u.username, u.avatar, p.current_level, f.created_at
             FROM friendships f JOIN users u ON u.id = f.requester_id JOIN player_progress p ON p.user_id = u.id
             WHERE f.receiver_id = ? AND f.status = 'pending' AND u.status = 'active' ORDER BY f.id DESC",
            [$me]
        );
        return array_map(fn($r) => self::card($r) + ['request_id' => (int) $r['request_id']], $rows);
    }

    public static function pendingCount(int $me): int
    {
        return (int) Database::val("SELECT COUNT(*) FROM friendships WHERE receiver_id = ? AND status = 'pending'", [$me]);
    }

    public static function answerRequest(int $me, int $requestId, bool $accept): void
    {
        $f = Database::one("SELECT * FROM friendships WHERE id = ? AND receiver_id = ? AND status = 'pending'", [$requestId, $me]);
        if (!$f) {
            throw new HttpException(404, 'Demande introuvable.', 'not_found');
        }
        Database::run('UPDATE friendships SET status = ?, updated_at = ? WHERE id = ?', [$accept ? 'accepted' : 'rejected', Util::now(), $requestId]);
        if ($accept) {
            $name = (string) Database::val('SELECT username FROM users WHERE id = ?', [$me]);
            EventService::emit([(int) $f['requester_id'], $me], 'friend:accepted', []);
            NotificationService::create((int) $f['requester_id'], 'friend', 'Demande acceptée', $name . ' a accepté votre demande.', url('social'));
        }
    }

    public static function removeFriend(int $me, int $otherId): void
    {
        Database::run("UPDATE friendships SET status = 'rejected', updated_at = ? WHERE pair_key = ? AND status = 'accepted'", [Util::now(), self::pairKey($me, $otherId)]);
    }

    public static function friends(int $me): array
    {
        $rows = Database::all(
            "SELECT u.id, u.username, u.avatar, u.last_seen_at, p.current_level,
                    EXISTS(SELECT 1 FROM match_players mp JOIN matches m ON m.id = mp.match_id WHERE mp.user_id = u.id AND m.status IN ('starting','playing')) AS in_game,
                    EXISTS(SELECT 1 FROM queue_entries e WHERE e.user_id = u.id AND e.status = 'searching') AS waiting,
                    (SELECT COUNT(*) FROM messages ms WHERE ms.sender_id = u.id AND ms.receiver_id = ? AND ms.read_at IS NULL) AS unread
             FROM friendships f
             JOIN users u ON u.id = IF(f.requester_id = ?, f.receiver_id, f.requester_id)
             JOIN player_progress p ON p.user_id = u.id
             WHERE f.status = 'accepted' AND (f.requester_id = ? OR f.receiver_id = ?) AND u.status = 'active'
             ORDER BY u.username",
            [$me, $me, $me, $me]
        );
        $out = array_map(fn($r) => self::card($r) + ['status' => self::presence($r), 'unread' => (int) $r['unread']], $rows);
        $weight = ['online' => 0, 'waiting' => 1, 'in_game' => 2, 'offline' => 3];
        usort($out, fn($a, $b) => [$weight[$a['status']], $a['username']] <=> [$weight[$b['status']], $b['username']]);
        return $out;
    }

    // ---------------------------------------------------------------- messagerie

    public static function unreadCount(int $me): int
    {
        return (int) Database::val('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND read_at IS NULL', [$me]);
    }

    public static function conversation(int $me, int $otherId, int $beforeId = 0): array
    {
        if (!self::areFriends($me, $otherId)) {
            throw new HttpException(403, 'La messagerie est réservée à vos amis.', 'not_friends');
        }
        $sql = 'SELECT id, sender_id, content, read_at, created_at FROM messages
                WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))';
        $params = [$me, $otherId, $otherId, $me];
        if ($beforeId > 0) {
            $sql .= ' AND id < ?';
            $params[] = $beforeId;
        }
        $rows = array_reverse(Database::all($sql . ' ORDER BY id DESC LIMIT 50', $params));
        Database::run('UPDATE messages SET read_at = ? WHERE receiver_id = ? AND sender_id = ? AND read_at IS NULL', [Util::now(), $me, $otherId]);
        return array_map(fn($r) => [
            'id'    => (int) $r['id'],
            'mine'  => (int) $r['sender_id'] === $me,
            'content' => $r['content'],
            'created_at_ms' => Util::ms($r['created_at']),
        ], $rows);
    }

    public static function sendMessage(int $me, int $otherId, string $content): array
    {
        $content = trim($content);
        if ($content === '' || mb_strlen($content) > 1000) {
            throw new HttpException(422, 'Message vide ou trop long (1000 caractères maximum).', 'validation', ['content' => 'Message vide ou trop long.']);
        }
        if (!self::areFriends($me, $otherId)) {
            throw new HttpException(403, 'La messagerie est réservée à vos amis.', 'not_friends');
        }
        $now = Util::now();
        $id = Database::insert('INSERT INTO messages (sender_id, receiver_id, content, created_at) VALUES (?, ?, ?, ?)', [$me, $otherId, $content, $now]);
        $name = (string) Database::val('SELECT username FROM users WHERE id = ?', [$me]);
        EventService::emit($otherId, 'message:new', [
            'message_id' => $id, 'from_id' => $me, 'from' => $name, 'preview' => mb_substr($content, 0, 80),
        ]);
        return ['id' => $id, 'mine' => true, 'content' => $content, 'created_at_ms' => Util::ms($now)];
    }

    // ---------------------------------------------------------------- invitations

    public static function expireInvitations(): void
    {
        Database::run("UPDATE game_invitations SET status = 'expired' WHERE status = 'pending' AND expires_at < ?", [Util::now()]);
    }

    public static function invite(int $me, int $receiverId, int $queueId): array
    {
        if (!self::areFriends($me, $receiverId)) {
            throw new HttpException(403, 'Vous ne pouvez inviter que vos amis.', 'not_friends');
        }
        $queue = MatchmakingService::queue($queueId);
        MatchmakingService::assertEligible($me, $queue);
        $receiver = self::userRow($receiverId);
        self::expireInvitations();
        Database::run("UPDATE game_invitations SET status = 'expired' WHERE sender_id = ? AND status = 'pending'", [$me]);

        $secs = (int) Config::get('app.invitation_seconds', 60);
        $expires = Util::after($secs);
        $id = Database::insert(
            "INSERT INTO game_invitations (sender_id, receiver_id, game_id, queue_id, status, expires_at, created_at) VALUES (?, ?, ?, ?, 'pending', ?, ?)",
            [$me, $receiverId, $queue['game_id'], $queueId, $expires, Util::now()]
        );
        $name = (string) Database::val('SELECT username FROM users WHERE id = ?', [$me]);
        EventService::emit($receiverId, 'invitation:new', [
            'invitation_id' => $id, 'from' => $name, 'from_id' => $me, 'game' => $queue['game_name'],
            'queue' => $queue['name'], 'amount' => (int) $queue['entry_amount'], 'min_level' => (int) $queue['min_level'],
            'expires_at_ms' => Util::ms($expires),
        ]);
        return ['id' => $id, 'to' => $receiver['username'], 'expires_at_ms' => Util::ms($expires)];
    }

    public static function pendingInvitations(int $me): array
    {
        self::expireInvitations();
        $rows = Database::all(
            "SELECT i.id, i.expires_at, u.id AS from_id, u.username, q.name AS queue, q.entry_amount, q.min_level, g.name AS game
             FROM game_invitations i JOIN users u ON u.id = i.sender_id JOIN queues q ON q.id = i.queue_id JOIN games g ON g.id = i.game_id
             WHERE i.receiver_id = ? AND i.status = 'pending' ORDER BY i.id DESC",
            [$me]
        );
        return array_map(fn($r) => [
            'invitation_id' => (int) $r['id'], 'from' => $r['username'], 'from_id' => (int) $r['from_id'], 'game' => $r['game'],
            'queue' => $r['queue'], 'amount' => (int) $r['entry_amount'], 'min_level' => (int) $r['min_level'], 'expires_at_ms' => Util::ms($r['expires_at']),
        ], $rows);
    }

    public static function acceptInvitation(int $me, int $id): array
    {
        try {
            $r = Database::transaction(function () use ($me, $id) {
                $i = Database::one('SELECT * FROM game_invitations WHERE id = ? FOR UPDATE', [$id]);
                if (!$i || (int) $i['receiver_id'] !== $me) {
                    throw new HttpException(404, 'Invitation introuvable.', 'not_found');
                }
                if ($i['status'] !== 'pending') {
                    throw new HttpException(409, "Cette invitation n'est plus valable.", 'closed');
                }
                if (Util::ts($i['expires_at']) < time()) {
                    Database::run("UPDATE game_invitations SET status = 'expired' WHERE id = ?", [$id]);
                    return ['expired' => true];
                }
                $queue = MatchmakingService::queue((int) $i['queue_id']);
                $senderName = (string) Database::val('SELECT username FROM users WHERE id = ?', [$i['sender_id']]);
                MatchmakingService::assertEligible($me, $queue);
                MatchmakingService::assertEligible((int) $i['sender_id'], $queue, $senderName);
                $matchId = GameService::createMatch((int) $i['queue_id'], [(int) $i['sender_id'], $me], false);
                Database::run("UPDATE game_invitations SET status = 'accepted', match_id = ? WHERE id = ?", [$matchId, $id]);
                EventService::emit([(int) $i['sender_id'], $me], 'match:found', ['match_id' => $matchId]);
                return ['expired' => false, 'match_id' => $matchId];
            });
        } catch (HttpException $e) {
            if (in_array($e->errorCode, ['insufficient_funds', 'in_match', 'in_queue', 'level_required', 'disabled'], true)) {
                $i = Database::one('SELECT sender_id FROM game_invitations WHERE id = ?', [$id]);
                Database::run("UPDATE game_invitations SET status = 'rejected' WHERE id = ? AND status = 'pending'", [$id]);
                if ($i) {
                    EventService::emit((int) $i['sender_id'], 'invitation:rejected', ['invitation_id' => $id, 'reason' => $e->getMessage()]);
                }
            }
            throw $e;
        }
        if ($r['expired']) {
            throw new HttpException(409, 'Cette invitation a expiré.', 'expired');
        }
        return ['match_id' => $r['match_id']];
    }

    public static function rejectInvitation(int $me, int $id): void
    {
        $i = Database::one("SELECT sender_id FROM game_invitations WHERE id = ? AND receiver_id = ? AND status = 'pending'", [$id, $me]);
        if (!$i) {
            throw new HttpException(404, 'Invitation introuvable.', 'not_found');
        }
        Database::run("UPDATE game_invitations SET status = 'rejected' WHERE id = ?", [$id]);
        EventService::emit((int) $i['sender_id'], 'invitation:rejected', ['invitation_id' => $id, 'reason' => 'Votre invitation a été refusée.']);
    }
}
