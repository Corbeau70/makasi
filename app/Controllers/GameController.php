<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\MatchmakingService;

class GameController extends Controller
{
    public function show(string $slug): void
    {
        $user = $this->requireAuth();
        $game = Database::one('SELECT * FROM games WHERE slug = ? AND status = "active"', [$slug]);
        if (!$game) {
            http_response_code(404);
            $this->view('errors/404');
        }
        $queues = Database::all(
            'SELECT * FROM queues WHERE game_id = ? AND status = "active" ORDER BY min_level', [$game['id']]);

        $activeMatch = MatchmakingService::activeMatch((int)$user['id']);
        $activeEntry = MatchmakingService::activeEntry((int)$user['id']);

        $others = Database::all(
            'SELECT g.*, (SELECT COUNT(*) FROM queues q WHERE q.game_id = g.id) AS queue_count
             FROM games g WHERE g.status = "active" AND g.id <> ? ORDER BY g.id', [$game['id']]);

        $this->view('games/show', compact('user', 'game', 'queues', 'activeMatch', 'activeEntry', 'others'));
    }

    public function waitingRoom(): void
    {
        $user = $this->requireAuth();
        $entry = MatchmakingService::activeEntry((int)$user['id']);
        if (!$entry) {
            header('Location: '.url('accueil'));
            exit;
        }
        $this->view('games/waiting', ['user' => $user, 'entry' => $entry]);
    }

    public function joinQueue(string $id): void
    {
        $user = $this->requireAuth(true);
        $result = MatchmakingService::join($user, (int)$id);
        $status = $result['ok'] ? 200 : 409;
        if (!$result['ok']) {
            json_response(['ok' => false, 'error' => $result['error']], $status);
        }
        json_response([
            'ok' => true,
            'match_id' => $result['match_id'],
            'redirect' => $result['match_id']
                ? url('partie/'.$result['match_id'])
                : url('salle-attente'),
        ]);
    }

    public function currentEntry(): void
    {
        $user = $this->requireAuth(true);
        $entry = MatchmakingService::activeEntry((int)$user['id']);
        if ($entry) {
            $matchId = MatchmakingService::tryBotMatch((int)$user['id'], (int)$entry['queue_id']);
            if (!$matchId) {
                $matchId = MatchmakingService::tryMatch((int)$entry['queue_id']);
            }
            if ($matchId) {
                json_response(['ok' => true, 'status' => 'matched', 'match_id' => $matchId,
                    'redirect' => url('partie/'.$matchId)]);
            }
            json_response([
                'ok' => true, 'status' => 'searching',
                'queue' => $entry['queue_name'], 'game' => $entry['game_name'],
                'amount' => (int)$entry['reserved_amount'],
                'waiting_since' => $entry['joined_at'],
            ]);
        }
        $match = MatchmakingService::activeMatch((int)$user['id']);
        if ($match) {
            json_response(['ok' => true, 'status' => 'matched', 'match_id' => (int)$match['id'],
                'redirect' => url('partie/'.$match['id'])]);
        }
        json_response(['ok' => true, 'status' => 'idle']);
    }

    public function cancelQueue(): void
    {
        $user = $this->requireAuth(true);
        $cancelled = MatchmakingService::cancel((int)$user['id']);
        json_response(['ok' => $cancelled,
            'error' => $cancelled ? null : 'Aucune recherche en cours.']);
    }

    public function search(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) {
            json_response(['ok' => true, 'games' => []]);
        }
        $games = Database::all(
            'SELECT name, slug, category, image, description FROM games
             WHERE status = "active" AND name LIKE ? LIMIT 8', ['%'.$q.'%']);
        json_response(['ok' => true, 'games' => $games]);
    }
}
