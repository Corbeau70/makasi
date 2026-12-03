<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\ExperienceService;
use App\Services\MatchmakingService;
use App\Services\RankingService;

class HomeController extends Controller
{
    public function landing(): void
    {
        $games = Database::all('SELECT * FROM games WHERE status = "active" ORDER BY id');
        $soon = Database::all('SELECT * FROM games WHERE status = "inactive" ORDER BY id');
        $topPlayers = [];
        $season = RankingService::currentSeason();
        if ($season) {
            $topPlayers = array_slice(RankingService::standings((int)$season['id'], 5), 0, 5);
        }
        $playersCount = (int)Database::value('SELECT COUNT(*) FROM users WHERE status = "active"');
        $matchesCount = (int)Database::value('SELECT COUNT(*) FROM matches WHERE status = "finished"');
        $this->view('home/landing', compact('games', 'soon', 'topPlayers', 'playersCount', 'matchesCount', 'season'));
    }

    public function dashboard(): void
    {
        $user = $this->requireAuth();
        [$inLevel, $need, $pct] = ExperienceService::progress((int)$user['total_xp']);

        $games = Database::all('SELECT * FROM games WHERE status = "active" ORDER BY id');
        $soon = Database::all('SELECT * FROM games WHERE status = "inactive" ORDER BY id');

        $history = Database::all(
            'SELECT m.id, m.status, m.result, m.finished_at, m.created_at, g.name AS game_name, q.name AS queue_name,
                    mp.entry_amount, mp.result AS my_result, mp.xp_earned,
                    opp.username AS opponent, opp.avatar AS opponent_avatar
             FROM match_players mp
             JOIN matches m ON m.id = mp.match_id
             JOIN games g ON g.id = m.game_id
             JOIN queues q ON q.id = m.queue_id
             LEFT JOIN match_players mpo ON mpo.match_id = m.id AND mpo.user_id <> mp.user_id
             LEFT JOIN users opp ON opp.id = mpo.user_id
             WHERE mp.user_id = ?
             ORDER BY m.id DESC LIMIT 5', [$user['id']]);

        $activeMatch = MatchmakingService::activeMatch((int)$user['id']);
        $activeEntry = MatchmakingService::activeEntry((int)$user['id']);

        $this->view('home/dashboard', compact(
            'user', 'inLevel', 'need', 'pct', 'games', 'soon', 'history', 'activeMatch', 'activeEntry'
        ), 'main');
    }
}
