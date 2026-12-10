<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Controller, HttpException, Request, Response};
use App\Services\RankingService;

final class RankingController extends Controller
{
    private function board(array $season, ?int $me): array
    {
        return [
            'season' => ['id' => (int) $season['id'], 'name' => $season['name'], 'status' => $season['status'],
                'starts_at' => $season['starts_at'], 'ends_at' => $season['ends_at']],
            'rows' => RankingService::leaderboard((int) $season['id'], 100),
            'me' => $me ? RankingService::position((int) $season['id'], $me) : null,
        ];
    }

    public function current(Request $req, array $p): Response
    {
        return $this->ok($this->board(RankingService::current(), $this->uid()));
    }

    public function seasons(Request $req, array $p): Response
    {
        RankingService::ensureActive();
        return $this->ok(RankingService::seasons());
    }

    public function season(Request $req, array $p): Response
    {
        $s = RankingService::season((int) $p['id']) ?? throw new HttpException(404, 'Saison introuvable.', 'not_found');
        return $this->ok($this->board($s, $this->uid()));
    }

    public function me(Request $req, array $p): Response
    {
        return $this->ok(RankingService::position((int) $p['id'], $this->uid()));
    }
}
