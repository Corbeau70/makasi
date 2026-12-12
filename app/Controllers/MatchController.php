<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\MatchmakingService;
use App\Services\RewardService;

class MatchController extends Controller
{
    public function show(string $id): void
    {
        $user = $this->requireAuth();
        $data = $this->loadMatch((int)$id, (int)$user['id']);
        if (!$data) {
            http_response_code(404);
            $this->view('errors/404');
        }
        [$match, $players] = $data;
        $game = Database::one('SELECT * FROM games WHERE id = ?', [$match['game_id']]);
        $queue = Database::one('SELECT * FROM queues WHERE id = ?', [$match['queue_id']]);
        $this->view('games/play', [
            'user' => $user, 'match' => $match, 'players' => $players,
            'game' => $game, 'queue' => $queue,
            'rematchSeconds' => (int)config('gameplay.rematch_seconds'),
        ]);
    }

    private function loadMatch(int $matchId, int $userId): ?array
    {
        $match = Database::one('SELECT * FROM matches WHERE id = ?', [$matchId]);
        if (!$match) return null;
        $players = Database::all(
            'SELECT mp.*, u.username, u.avatar, p.current_level
             FROM match_players mp
             JOIN users u ON u.id = mp.user_id
             LEFT JOIN player_progress p ON p.user_id = u.id
             WHERE mp.match_id = ? ORDER BY mp.seat', [$matchId]);
        $mine = array_filter($players, fn($p) => (int)$p['user_id'] === $userId);
        if (!$mine) return null;
        return [$match, $players];
    }

    private function mySeat(array $players, int $userId): int
    {
        foreach ($players as $p) {
            if ((int)$p['user_id'] === $userId) return (int)$p['seat'];
        }
        return 0;
    }

    /** Le moteur décide qui peut agir (tours alternés, phase simultanée, …). */
    private function isMyTurn(array $state, int $mySeat, int $gameId): bool
    {
        $engine = MatchmakingService::engineForGame($gameId);
        if ($engine && method_exists($engine, 'isPlayersTurn')) {
            return (bool)$engine->isPlayersTurn($state, $mySeat);
        }
        if (($state['winner'] ?? null) !== null) return false;
        return (int)($state['turn'] ?? 0) === $mySeat;
    }

    private function turnUserId(?object $engine, array $state, array $players): ?int
    {
        $seat = $engine && method_exists($engine, 'currentTurnSeat')
            ? (int)$engine->currentTurnSeat($state)
            : (int)($state['turn'] ?? 0);
        return $seat > 0 ? ((int)($players[$seat - 1]['user_id'] ?? 0) ?: null) : null;
    }

    public function state(string $id): void
    {
        $user = $this->requireAuth(true);
        $userId = (int)$user['id'];
        $payload = Database::transaction(function () use ($id, $userId) {
            $match = Database::one('SELECT * FROM matches WHERE id = ? FOR UPDATE', [$id]);
            if (!$match) return ['error' => 'Partie introuvable'];
            $players = Database::all(
                'SELECT mp.*, u.username, u.avatar, p.current_level
                 FROM match_players mp
                 JOIN users u ON u.id = mp.user_id
                 LEFT JOIN player_progress p ON p.user_id = u.id
                 WHERE mp.match_id = ? ORDER BY mp.seat', [$id]);
            $mySeat = $this->mySeat($players, $userId);
            if (!$mySeat) return ['error' => 'Accès refusé'];

            $stateRow = Database::one('SELECT * FROM match_states WHERE match_id = ? FOR UPDATE', [$id]);
            $state = json_decode($stateRow['state_data'] ?? '{}', true) ?: [];
            $engine = MatchmakingService::engineForGame((int)$match['game_id']);
            $changed = false;

            if ($match['status'] === 'playing' && $engine) {
                if ($engine->isTurnExpired($state)) {
                    $state = $engine->enforceTimeout($state);
                    $changed = true;
                }
                if (($state['winner'] ?? null) === null && (int)$match['is_bot'] === 1) {
                    $botSeat = $mySeat === 1 ? 2 : 1;
                    $move = $engine->botMove($state, $botSeat);
                    if ($move) {
                        $state = $engine->applyAction($state, $botSeat, $move);
                        $changed = true;
                    }
                }
                if (($state['winner'] ?? null) !== null) {
                    $winnerSeat = (int)$state['winner'];
                    $result = $winnerSeat === 0 ? 'draw' : (($state['result'] ?? 'win') === 'forfeit' ? 'forfeit' : 'win');
                    $winnerId = $winnerSeat === 0
                        ? null
                        : (int)($players[$winnerSeat - 1]['user_id'] ?? null);
                    RewardService::settle((int)$match['id'], $result, $winnerId);
                    $match = Database::one('SELECT * FROM matches WHERE id = ?', [$id]);
                    $changed = true;
                }
                if ($changed) {
                    Database::run(
                        'UPDATE match_states SET state_data = ?, current_turn_user_id = ?, version = version + 1 WHERE id = ?',
                        [json_encode($state, JSON_UNESCAPED_UNICODE),
                         $this->turnUserId($engine, $state, $players),
                         $stateRow['id']]);
                }
            }

            $rematch = null;
            if ($match['status'] === 'finished') {
                $rematch = Database::one(
                    'SELECT r.*, u.username AS requester_name
                     FROM rematches r JOIN users u ON u.id = r.requester_id
                     WHERE r.original_match_id = ? AND r.status = "pending"
                     ORDER BY r.id DESC LIMIT 1', [$id]);
                if ($rematch && strtotime($rematch['expires_at']) <= time()) {
                    Database::update('rematches', ['status' => 'expired'], 'id = ?', [$rematch['id']]);
                    $rematch = null;
                }
            }

            $visibleState = $engine && method_exists($engine, 'getVisibleState')
                ? $engine->getVisibleState($state, $mySeat)
                : $state;

            return compact('match', 'players', 'mySeat', 'rematch') + ['state' => $visibleState];
        });

        if (isset($payload['error'])) {
            json_response(['ok' => false, 'error' => $payload['error']], 403);
        }

        $match = $payload['match'];
        $players = array_map(function ($p) {
            return [
                'seat' => (int)$p['seat'], 'user_id' => (int)$p['user_id'],
                'username' => $p['username'], 'avatar' => $p['avatar'],
                'level' => (int)($p['current_level'] ?? 0),
                'entry' => (int)$p['entry_amount'],
                'result' => $p['result'], 'xp_earned' => (int)$p['xp_earned'],
            ];
        }, $payload['players']);

        $myPlayer = $players[$payload['mySeat'] - 1] ?? null;
        json_response([
            'ok' => true,
            'match' => [
                'id' => (int)$match['id'],
                'status' => $match['status'],
                'result' => $match['result'],
                'winner_id' => $match['winner_id'] !== null ? (int)$match['winner_id'] : null,
                'total_reward' => (int)$match['total_reward'],
                'is_bot' => (bool)$match['is_bot'],
                'finished_at' => $match['finished_at'],
            ],
            'players' => $players,
            'me' => ['seat' => $payload['mySeat'], 'user_id' => $userId],
            'state' => $payload['state'],
            'my_turn' => $match['status'] === 'playing' && $this->isMyTurn($payload['state'], $payload['mySeat'], (int)$match['game_id']),
            'rematch' => $payload['rematch'] ? [
                'id' => (int)$payload['rematch']['id'],
                'requester_id' => (int)$payload['rematch']['requester_id'],
                'requester_name' => $payload['rematch']['requester_name'],
                'i_am_requester' => (int)$payload['rematch']['requester_id'] === $userId,
                'expires_at' => $payload['rematch']['expires_at'],
            ] : null,
            'server_time' => time(),
        ]);
    }

    public function action(string $id): void
    {
        $user = $this->requireAuth(true);
        $userId = (int)$user['id'];
        $input = json_input();
        $action = is_array($input) ? $input : [];

        $response = Database::transaction(function () use ($id, $userId, $action) {
            $match = Database::one('SELECT * FROM matches WHERE id = ? FOR UPDATE', [$id]);
            if (!$match || $match['status'] !== 'playing') {
                return ['error' => 'La partie n\'est plus active.', 'code' => 409];
            }
            $players = Database::all(
                'SELECT mp.*, u.id AS uid FROM match_players mp JOIN users u ON u.id = mp.user_id
                 WHERE mp.match_id = ? ORDER BY mp.seat', [$id]);
            $mySeat = $this->mySeat($players, $userId);
            if (!$mySeat) return ['error' => 'Accès refusé', 'code' => 403];

            $stateRow = Database::one('SELECT * FROM match_states WHERE match_id = ? FOR UPDATE', [$id]);
            $state = json_decode($stateRow['state_data'] ?? '{}', true) ?: [];
            $engine = MatchmakingService::engineForGame((int)$match['game_id']);
            if (!$engine) return ['error' => 'Moteur de jeu indisponible', 'code' => 500];

            if (!$engine->validateAction($state, $mySeat, $action)) {
                return ['error' => 'Action refusée : coup invalide ou ce n\'est pas votre tour.', 'code' => 422];
            }
            $state = $engine->applyAction($state, $mySeat, $action);

            $finished = $engine->checkResult($state);
            $settled = null;
            if ($finished) {
                $res = $engine->getResult($state);
                $winnerSeat = $res['winner_seat'];
                $winnerId = $winnerSeat ? (int)($players[$winnerSeat - 1]['uid'] ?? 0) : null;
                $settled = RewardService::settle((int)$match['id'], $res['result'], $winnerId);
                $match = Database::one('SELECT * FROM matches WHERE id = ?', [$id]);
            } elseif ((int)$match['is_bot'] === 1) {
                $botSeat = $mySeat === 1 ? 2 : 1;
                $move = $engine->botMove($state, $botSeat);
                if ($move) $state = $engine->applyAction($state, $botSeat, $move);
                if ($engine->checkResult($state)) {
                    $res = $engine->getResult($state);
                    $winnerSeat = $res['winner_seat'];
                    $winnerId = $winnerSeat ? (int)($players[$winnerSeat - 1]['uid'] ?? 0) : null;
                    $settled = RewardService::settle((int)$match['id'], $res['result'], $winnerId);
                    $match = Database::one('SELECT * FROM matches WHERE id = ?', [$id]);
                }
            }

            Database::run(
                'UPDATE match_states SET state_data = ?, current_turn_user_id = ?, version = version + 1 WHERE id = ?',
                [json_encode($state, JSON_UNESCAPED_UNICODE),
                 $this->turnUserId($engine, $state, $players),
                 $stateRow['id']]);

            $visibleState = method_exists($engine, 'getVisibleState')
                ? $engine->getVisibleState($state, $mySeat)
                : $state;

            return ['state' => $visibleState, 'match' => $match, 'settled' => $settled];
        });

        if (isset($response['error'])) {
            json_response(['ok' => false, 'error' => $response['error']], $response['code']);
        }
        json_response([
            'ok' => true,
            'state' => $response['state'],
            'status' => $response['match']['status'],
            'result' => $response['match']['result'],
            'winner_id' => $response['match']['winner_id'] !== null ? (int)$response['match']['winner_id'] : null,
        ]);
    }

    public function abandon(string $id): void
    {
        $user = $this->requireAuth(true);
        $userId = (int)$user['id'];
        $response = Database::transaction(function () use ($id, $userId) {
            $match = Database::one('SELECT * FROM matches WHERE id = ? FOR UPDATE', [$id]);
            if (!$match || $match['status'] !== 'playing') {
                return ['error' => 'La partie n\'est plus active.', 'code' => 409];
            }
            $players = Database::all('SELECT * FROM match_players WHERE match_id = ? ORDER BY seat', [$id]);
            $mySeat = $this->mySeat($players, $userId);
            if (!$mySeat) return ['error' => 'Accès refusé', 'code' => 403];

            $opponent = (int)($players[$mySeat === 1 ? 1 : 0]['user_id'] ?? 0);
            $settled = RewardService::settle((int)$match['id'], 'forfeit', $opponent);
            return ['settled' => $settled, 'status' => 'finished', 'result' => 'forfeit', 'winner_id' => $opponent];
        });
        if (isset($response['error'])) {
            json_response(['ok' => false, 'error' => $response['error']], $response['code']);
        }
        json_response(['ok' => true] + $response);
    }

    // ---------------- Revanche (RG-019 : délai 6 secondes) ----------------

    public function requestRematch(string $id): void
    {
        $user = $this->requireAuth(true);
        $userId = (int)$user['id'];
        $grace = (int)config('gameplay.rematch_seconds');

        $response = Database::transaction(function () use ($id, $userId, $grace) {
            $match = Database::one('SELECT * FROM matches WHERE id = ? FOR UPDATE', [$id]);
            if (!$match || $match['status'] !== 'finished') {
                return ['error' => 'La partie n\'est pas terminée.', 'code' => 409];
            }
            if ($match['finished_at'] && time() - strtotime($match['finished_at']) > $grace) {
                return ['error' => 'Le délai de revanche (6 secondes) est expiré.', 'code' => 410];
            }
            $existing = Database::one(
                'SELECT * FROM rematches WHERE original_match_id = ? AND status = "pending"', [$id]);
            if ($existing) {
                return ['rematch_id' => (int)$existing['id'], 'new_match_id' => $existing['new_match_id'] ? (int)$existing['new_match_id'] : null];
            }
            $players = Database::all('SELECT * FROM match_players WHERE match_id = ? ORDER BY seat', [$id]);
            $mySeat = $this->mySeat($players, $userId);
            if (!$mySeat) return ['error' => 'Accès refusé', 'code' => 403];
            $opponentId = (int)($players[$mySeat === 1 ? 1 : 0]['user_id'] ?? 0);

            $isBot = (int)$match['is_bot'] === 1;
            $rematchId = Database::insert('rematches', [
                'original_match_id' => (int)$match['id'],
                'requester_id' => $userId, 'opponent_id' => $opponentId,
                'status' => 'pending',
                'expires_at' => date('Y-m-d H:i:s', max(time() + $grace, strtotime((string)$match['finished_at']) + $grace + 3)),
            ]);

            if ($isBot) {
                $newId = $this->createRematchMatch((int)$match['game_id'], (int)$match['queue_id'], $players);
                Database::update('rematches', ['status' => 'accepted', 'new_match_id' => $newId], 'id = ?', [$rematchId]);
                return ['rematch_id' => $rematchId, 'new_match_id' => $newId, 'bot_accepted' => true];
            }
            return ['rematch_id' => $rematchId, 'new_match_id' => null];
        });

        if (isset($response['error'])) {
            json_response(['ok' => false, 'error' => $response['error']], $response['code']);
        }
        json_response(['ok' => true] + $response);
    }

    public function pendingRematch(): void
    {
        $user = $this->requireAuth(true);
        $userId = (int)$user['id'];
        $row = Database::one(
            'SELECT r.*, u.username AS requester_name, m.game_id
             FROM rematches r
             JOIN users u ON u.id = r.requester_id
             JOIN matches m ON m.id = r.original_match_id
             WHERE r.opponent_id = ? AND r.status = "pending" AND r.expires_at > NOW()
             ORDER BY r.id DESC LIMIT 1', [$userId]);
        json_response(['ok' => true, 'rematch' => $row ? [
            'id' => (int)$row['id'],
            'requester_name' => $row['requester_name'],
            'original_match_id' => (int)$row['original_match_id'],
            'expires_at' => $row['expires_at'],
        ] : null]);
    }

    public function acceptRematch(string $id): void
    {
        $user = $this->requireAuth(true);
        $userId = (int)$user['id'];
        $response = Database::transaction(function () use ($id, $userId) {
            $rematch = Database::one('SELECT * FROM rematches WHERE id = ? FOR UPDATE', [$id]);
            if (!$rematch || (int)$rematch['opponent_id'] !== $userId) {
                return ['error' => 'Demande introuvable.', 'code' => 404];
            }
            if ($rematch['status'] !== 'pending') {
                return ['error' => 'Cette demande n\'est plus valide.', 'code' => 410];
            }
            if (strtotime($rematch['expires_at']) <= time()) {
                Database::update('rematches', ['status' => 'expired'], 'id = ?', [$id]);
                return ['error' => 'La demande de revanche a expiré.', 'code' => 410];
            }
            $original = Database::one('SELECT * FROM matches WHERE id = ?', [$rematch['original_match_id']]);
            $players = Database::all('SELECT * FROM match_players WHERE match_id = ? ORDER BY seat', [$rematch['original_match_id']]);

            $eligibility = $this->checkRematchEligibility($players, $userId);
            if ($eligibility !== null) return ['error' => $eligibility, 'code' => 409];

            $newId = $this->createRematchMatch((int)$original['game_id'], (int)$original['queue_id'], $players);
            Database::update('rematches', ['status' => 'accepted', 'new_match_id' => $newId], 'id = ?', [$id]);
            return ['new_match_id' => $newId];
        });
        if (isset($response['error'])) {
            json_response(['ok' => false, 'error' => $response['error']], $response['code']);
        }
        json_response(['ok' => true, 'redirect' => url('partie/'.$response['new_match_id'])] + $response);
    }

    public function rejectRematch(string $id): void
    {
        $user = $this->requireAuth(true);
        $userId = (int)$user['id'];
        $rematch = Database::one('SELECT * FROM rematches WHERE id = ?', [$id]);
        if ($rematch && (int)$rematch['opponent_id'] === $userId && $rematch['status'] === 'pending') {
            Database::update('rematches', ['status' => 'rejected'], 'id = ?', [$id]);
        }
        json_response(['ok' => true]);
    }

    /** Vérifie soldes et disponibilité des deux joueurs avant la nouvelle partie. */
    private function checkRematchEligibility(array $players, int $actorId): ?string
    {
        $entry = (int)($players[0]['entry_amount'] ?? 0);
        foreach ($players as $p) {
            $pid = (int)$p['user_id'];
            if (MatchmakingService::activeMatch($pid)) return 'Un joueur est déjà dans une autre partie.';
            if (MatchmakingService::activeEntry($pid)) return 'Un joueur est déjà inscrit dans une file d\'attente.';
            $wallet = Database::one('SELECT * FROM wallets WHERE user_id = ?', [$pid]);
            if (!$wallet || (int)$wallet['balance_available'] < $entry) {
                return $pid === $actorId
                    ? 'Solde insuffisant pour cette revanche.'
                    : 'Votre adversaire n\'a plus assez de Coins.';
            }
        }
        return null;
    }

    private function createRematchMatch(int $gameId, int $queueId, array $players): int
    {
        $ids = array_map(fn($p) => (int)$p['user_id'], $players);
        $entry = (int)($players[0]['entry_amount'] ?? 0);
        $isBot = count($ids) === 2 && Database::value('SELECT email FROM users WHERE id = ?', [$ids[1]]) === 'bot@makasi.local';
        return MatchmakingService::createMatch($gameId, $queueId, $ids, $entry, $isBot);
    }
}
