<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Controller, Request, Response};
use App\Services\MatchmakingService;

final class QueueController extends Controller
{
    public function join(Request $req, array $p): Response
    {
        return $this->ok(MatchmakingService::join($this->uid(), (int) $p['id']), 201);
    }

    public function cancel(Request $req, array $p): Response
    {
        MatchmakingService::cancel($this->uid());
        return $this->ok(['cancelled' => true]);
    }

    public function current(Request $req, array $p): Response
    {
        return $this->ok(MatchmakingService::current($this->uid()));
    }
}
