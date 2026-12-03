<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\RankingService;

class RankingController extends Controller
{
    public function index(): void
    {
        $user = $this->requireAuth();
        $seasons = RankingService::seasons();
        $current = $seasons[0] ?? null;
        $standings = $current ? RankingService::standings((int)$current['id']) : [];

        $myRank = null;
        if ($current) {
            foreach ($standings as $i => $s) {
                if ((int)$s['user_id'] === (int)$user['id']) {
                    $myRank = $i + 1;
                    break;
                }
            }
        }

        $archived = array_slice($seasons, 1);
        $archives = [];
        foreach ($archived as $s) {
            $rows = RankingService::standings((int)$s['id'], 10);
            $mine = Database::one(
                'SELECT * FROM season_player_stats WHERE season_id = ? AND user_id = ?',
                [$s['id'], $user['id']]);
            $archives[] = ['season' => $s, 'top' => array_slice($rows, 0, 3), 'mine' => $mine];
        }

        $this->view('ranking/index', compact('user', 'current', 'standings', 'myRank', 'archives'));
    }

    public function currentApi(): void
    {
        $this->requireAuth(true);
        $season = RankingService::currentSeason();
        if (!$season) json_response(['ok' => true, 'season' => null, 'standings' => []]);
        json_response(['ok' => true, 'season' => $season,
            'standings' => RankingService::standings((int)$season['id'])]);
    }
}
