<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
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

        $games = Database::all('SELECT * FROM games WHERE status = "active" ORDER BY id');
        $soon = Database::all('SELECT * FROM games WHERE status = "inactive" ORDER BY id');

        // Popularité : nombre de parties terminées par jeu
        $counts = [];
        foreach (Database::all(
            'SELECT game_id, COUNT(*) AS n FROM matches WHERE status = "finished" GROUP BY game_id'
        ) as $row) {
            $counts[(int)$row['game_id']] = (int)$row['n'];
        }
        $popular = $games;
        usort($popular, fn (array $a, array $b) => ($counts[(int)$b['id']] ?? 0) <=> ($counts[(int)$a['id']] ?? 0));
        $popularCount = $counts;

        // Actualités de la plateforme
        $season = RankingService::currentSeason();
        $seasonEnds = $season ? strtotime($season['ends_at']) : null;
        $seasonDays = $seasonEnds ? max(0, (int)ceil(($seasonEnds - time()) / 86400)) : null;
        $playersCount = (int)Database::value('SELECT COUNT(*) FROM users WHERE status = "active"');
        $matchesCount = (int)Database::value('SELECT COUNT(*) FROM matches WHERE status = "finished"');
        $coinsWon = (int)Database::value(
            'SELECT COALESCE(SUM(total_reward), 0) FROM matches WHERE status = "finished" AND winner_id IS NOT NULL'
        );

        $news = [
            ['icon' => 'trophy', 'tone' => 'gold', 'title' => 'Saison en cours',
             'text' => $season
                ? 'La ' . $season['name'] . ' se termine dans ' . $seasonDays . ' jour(s). Chaque victoire compte pour le classement final !'
                : 'Une nouvelle saison arrive bientôt. Préparez vos stratégies !',
             'cta' => ['label' => 'Voir le classement', 'url' => 'classement']],
            ['icon' => 'sparkles', 'tone' => 'violet', 'title' => 'Nouveaux jeux en préparation',
             'text' => 'Dames Éclair, Yam’s Pro et Bataille Royale arrivent bientôt dans l’arène. Restez à l’affût !',
             'cta' => null],
            ['icon' => 'flame', 'tone' => 'red', 'title' => 'La communauté s’agrandit',
             'text' => $playersCount . ' joueurs actifs, ' . $matchesCount . ' confrontations jouées et '
                . number_format($coinsWon, 0, ',', ' ') . ' Coins redistribués aux vainqueurs.',
             'cta' => null],
            ['icon' => 'gift', 'tone' => 'green', 'title' => 'Recharges de Coins',
             'text' => 'Rechargez votre portefeuille en quelques secondes via Airtel Money ou Moov Money (paiement simulé en démonstration).',
             'cta' => ['label' => 'Aller à la boutique', 'url' => 'boutique']],
        ];

        $activeMatch = MatchmakingService::activeMatch((int)$user['id']);
        $activeEntry = MatchmakingService::activeEntry((int)$user['id']);

        $this->view('home/dashboard', compact(
            'user', 'games', 'soon', 'popular', 'popularCount', 'news', 'activeMatch', 'activeEntry'
        ), 'main');
    }
}
