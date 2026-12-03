<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\MatchmakingService;
use App\Services\NotificationService;

class SocialController extends Controller
{
    public function index(): void
    {
        $user = $this->requireAuth();
        $games = Database::all('SELECT * FROM games WHERE status = "active"');
        $this->view('social/index', ['user' => $user, 'games' => $games]);
    }

    /** Agrégat temps réel : amis, demandes, invitations, conversations. */
    public function feed(): void
    {
        $user = $this->requireAuth(true);
        $me = (int)$user['id'];

        $friends = Database::all(
            'SELECT u.id, u.username, u.avatar, p.current_level AS level,
                EXISTS(SELECT 1 FROM matches m JOIN match_players mp ON mp.match_id = m.id
                       WHERE mp.user_id = u.id AND m.status = "playing") AS in_game,
                (SELECT COUNT(*) FROM messages msg
                  WHERE msg.sender_id = u.id AND msg.receiver_id = ? AND msg.read_at IS NULL) AS unread
             FROM friendships f
             JOIN users u ON u.id = (CASE WHEN f.requester_id = ? THEN f.receiver_id ELSE f.requester_id END)
             LEFT JOIN player_progress p ON p.user_id = u.id
             WHERE (f.requester_id = ? OR f.receiver_id = ?) AND f.status = "accepted" AND u.status = "active"
             ORDER BY u.username', [$me, $me, $me, $me]);

        $requests = Database::all(
            'SELECT f.id, u.id AS user_id, u.username, u.avatar, f.created_at
             FROM friendships f JOIN users u ON u.id = f.requester_id
             WHERE f.receiver_id = ? AND f.status = "pending"', [$me]);

        $sent = Database::all(
            'SELECT f.id, u.username FROM friendships f JOIN users u ON u.id = f.receiver_id
             WHERE f.requester_id = ? AND f.status = "pending"', [$me]);

        $invitations = Database::all(
            'SELECT i.*, u.username AS sender_name, u.avatar AS sender_avatar,
                    g.name AS game_name, q.name AS queue_name, q.entry_amount
             FROM game_invitations i
             JOIN users u ON u.id = i.sender_id
             JOIN games g ON g.id = i.game_id
             JOIN queues q ON q.id = i.queue_id
             WHERE i.receiver_id = ? AND i.status = "pending" AND i.expires_at > NOW()
             ORDER BY i.id DESC', [$me]);

        Database::run('UPDATE game_invitations SET status = "expired"
                       WHERE receiver_id = ? AND status = "pending" AND expires_at <= NOW()', [$me]);

        json_response(['ok' => true, 'friends' => $friends, 'requests' => $requests,
            'sent' => $sent, 'invitations' => $invitations]);
    }

    public function friendsData(): void
    {
        $this->requireAuth(true);
        $this->feed();
    }

    public function searchUsers(): void
    {
        $user = $this->requireAuth(true);
        $q = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) json_response(['ok' => true, 'users' => []]);
        $me = (int)$user['id'];
        $users = Database::all(
            'SELECT u.id, u.username, u.avatar, p.current_level AS level,
                (SELECT status FROM friendships f
                  WHERE (f.requester_id = ? AND f.receiver_id = u.id)
                     OR (f.receiver_id = ? AND f.requester_id = u.id) LIMIT 1) AS relation
             FROM users u
             LEFT JOIN player_progress p ON p.user_id = u.id
             WHERE u.username LIKE ? AND u.id <> ? AND u.status = "active"
             ORDER BY u.username LIMIT 10',
            [$me, $me, '%'.$q.'%', $me]);
        json_response(['ok' => true, 'users' => $users]);
    }

    public function sendRequest(): void
    {
        $user = $this->requireAuth(true);
        $targetId = (int)(json_input()['user_id'] ?? 0);
        if ($targetId === (int)$user['id'] || !$this->userExists($targetId)) {
            json_response(['ok' => false, 'error' => 'Utilisateur introuvable.'], 404);
        }
        $existing = Database::one(
            'SELECT * FROM friendships
             WHERE (requester_id = ? AND receiver_id = ?) OR (requester_id = ? AND receiver_id = ?)',
            [$user['id'], $targetId, $targetId, $user['id']]);
        if ($existing) {
            json_response(['ok' => false, 'error' => 'Une relation existe déjà avec ce joueur.'], 409);
        }
        Database::insert('friendships', ['requester_id' => $user['id'], 'receiver_id' => $targetId]);
        NotificationService::push($targetId, 'friend',
            'Demande d\'amitié de '.$user['username'], 'Acceptez pour discuter et vous inviter à jouer.', 'social');
        json_response(['ok' => true, 'message' => 'Demande envoyée.']);
    }

    public function acceptRequest(string $id): void
    {
        $user = $this->requireAuth(true);
        $f = Database::one('SELECT * FROM friendships WHERE id = ? AND receiver_id = ? AND status = "pending"',
            [$id, $user['id']]);
        if (!$f) json_response(['ok' => false, 'error' => 'Demande introuvable.'], 404);
        Database::update('friendships', ['status' => 'accepted'], 'id = ?', [$id]);
        NotificationService::push((int)$f['requester_id'], 'friend',
            $user['username'].' a accepté votre demande', 'Vous êtes désormais amis.', 'social');
        json_response(['ok' => true, 'message' => 'Ami ajouté.']);
    }

    public function rejectRequest(string $id): void
    {
        $user = $this->requireAuth(true);
        $f = Database::one('SELECT * FROM friendships WHERE id = ? AND receiver_id = ? AND status = "pending"',
            [$id, $user['id']]);
        if ($f) Database::update('friendships', ['status' => 'rejected'], 'id = ?', [$id]);
        json_response(['ok' => true, 'message' => 'Demande refusée.']);
    }

    public function sendMessage(): void
    {
        $user = $this->requireAuth(true);
        $input = json_input();
        $receiverId = (int)($input['receiver_id'] ?? 0);
        $content = trim((string)($input['content'] ?? ''));
        if ($content === '' || mb_strlen($content) > 1000) {
            json_response(['ok' => false, 'error' => 'Message vide ou trop long.'], 422);
        }
        if (!$this->areFriends((int)$user['id'], $receiverId)) {
            json_response(['ok' => false, 'error' => 'Vous devez être amis pour discuter.'], 403);
        }
        Database::insert('messages', ['sender_id' => $user['id'], 'receiver_id' => $receiverId, 'content' => $content]);
        json_response(['ok' => true]);
    }

    public function messages(): void
    {
        $user = $this->requireAuth(true);
        $otherId = (int)($_GET['user_id'] ?? 0);
        if (!$this->areFriends((int)$user['id'], $otherId)) {
            json_response(['ok' => false, 'error' => 'Conversation non autorisée.'], 403);
        }
        Database::run(
            'UPDATE messages SET read_at = NOW() WHERE receiver_id = ? AND sender_id = ? AND read_at IS NULL',
            [$user['id'], $otherId]);
        $messages = Database::all(
            'SELECT id, sender_id, receiver_id, content, created_at
             FROM messages
             WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
             ORDER BY id DESC LIMIT 60',
            [$user['id'], $otherId, $otherId, $user['id']]);
        json_response(['ok' => true, 'messages' => array_reverse($messages)]);
    }

    // ---------------- Invitations de jeu ----------------

    public function sendInvitation(): void
    {
        $user = $this->requireAuth(true);
        $input = json_input();
        $receiverId = (int)($input['receiver_id'] ?? 0);
        $queueId = (int)($input['queue_id'] ?? 0);
        if (!$this->areFriends((int)$user['id'], $receiverId)) {
            json_response(['ok' => false, 'error' => 'Vous devez être amis pour inviter.'], 403);
        }
        $queue = Database::one(
            'SELECT q.*, g.name AS game_name FROM queues q JOIN games g ON g.id = q.game_id
             WHERE q.id = ? AND q.status = "active"', [$queueId]);
        if (!$queue) json_response(['ok' => false, 'error' => 'File d\'attente invalide.'], 404);
        if ((int)$user['current_level'] < (int)$queue['min_level']) {
            json_response(['ok' => false, 'error' => 'Niveau insuffisant pour cette file.'], 403);
        }
        if (MatchmakingService::activeMatch((int)$user['id']) || MatchmakingService::activeEntry((int)$user['id'])) {
            json_response(['ok' => false, 'error' => 'Terminez votre partie ou votre recherche d\'abord.'], 409);
        }
        Database::insert('game_invitations', [
            'sender_id' => $user['id'], 'receiver_id' => $receiverId,
            'game_id' => $queue['game_id'], 'queue_id' => $queueId,
            'status' => 'pending',
            'expires_at' => date('Y-m-d H:i:s', time() + (int)config('gameplay.invitation_seconds')),
        ]);
        NotificationService::push($receiverId, 'invitation',
            $user['username'].' vous défie au '.$queue['game_name'].' !',
            'File '.$queue['name'].' — engagement de '.coins((int)$queue['entry_amount']).' Coins.', 'social');
        json_response(['ok' => true, 'message' => 'Invitation envoyée.']);
    }

    public function acceptInvitation(string $id): void
    {
        $user = $this->requireAuth(true);
        $userId = (int)$user['id'];
        $response = Database::transaction(function () use ($id, $userId) {
            $inv = Database::one('SELECT * FROM game_invitations WHERE id = ? FOR UPDATE', [$id]);
            if (!$inv || (int)$inv['receiver_id'] !== $userId || $inv['status'] !== 'pending') {
                return ['error' => 'Invitation introuvable ou expirée.', 'code' => 404];
            }
            if (strtotime($inv['expires_at']) <= time()) {
                Database::update('game_invitations', ['status' => 'expired'], 'id = ?', [$id]);
                return ['error' => 'Cette invitation a expiré.', 'code' => 410];
            }
            if (MatchmakingService::activeMatch($userId) || MatchmakingService::activeEntry($userId)) {
                return ['error' => 'Vous êtes déjà en partie ou en recherche.', 'code' => 409];
            }
            if (MatchmakingService::activeMatch((int)$inv['sender_id']) || MatchmakingService::activeEntry((int)$inv['sender_id'])) {
                Database::update('game_invitations', ['status' => 'expired'], 'id = ?', [$id]);
                return ['error' => 'Votre ami n\'est plus disponible.', 'code' => 409];
            }
            $queue = Database::one('SELECT * FROM queues WHERE id = ?', [$inv['queue_id']]);
            $wallet = Database::one('SELECT * FROM wallets WHERE user_id = ?', [$userId]);
            if ((int)$wallet['balance_available'] < (int)$queue['entry_amount']) {
                return ['error' => 'Solde insuffisant pour cette invitation.', 'code' => 409];
            }
            $matchId = MatchmakingService::createMatch(
                (int)$inv['game_id'], (int)$inv['queue_id'],
                [(int)$inv['sender_id'], $userId], (int)$queue['entry_amount']);
            Database::update('game_invitations', ['status' => 'accepted'], 'id = ?', [$id]);
            NotificationService::push((int)$inv['sender_id'], 'invitation',
                'Invitation acceptée !', 'Rendez-vous dans l\'arène.', 'partie/'.$matchId);
            return ['match_id' => $matchId];
        });
        if (isset($response['error'])) {
            json_response(['ok' => false, 'error' => $response['error']], $response['code']);
        }
        json_response(['ok' => true, 'redirect' => url('partie/'.$response['match_id'])]);
    }

    public function rejectInvitation(string $id): void
    {
        $user = $this->requireAuth(true);
        Database::update('game_invitations', ['status' => 'rejected'],
            'id = ? AND receiver_id = ?', [$id, $user['id']]);
        json_response(['ok' => true]);
    }

    private function userExists(int $id): bool
    {
        return (bool)Database::value('SELECT COUNT(*) FROM users WHERE id = ? AND status = "active"', [$id]);
    }

    private function areFriends(int $a, int $b): bool
    {
        return (bool)Database::value(
            'SELECT COUNT(*) FROM friendships
             WHERE status = "accepted"
               AND ((requester_id = ? AND receiver_id = ?) OR (requester_id = ? AND receiver_id = ?))',
            [$a, $b, $b, $a]);
    }
}
