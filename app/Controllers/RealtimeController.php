<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Config, Controller, Request, Response, Util};
use App\Services\{EventService, GameService, RevancheService, SocialService};

final class RealtimeController extends Controller
{
    /** Repli par polling : mêmes événements que Socket.IO. Sert aussi de signe de vie (présence). */
    public function events(Request $req, array $p): Response
    {
        $uid = $this->uid();
        RevancheService::expireStale();
        SocialService::expireInvitations();
        if ($req->input('after') === null) {
            return $this->ok(['last_id' => EventService::latestId($uid), 'events' => []]);
        }
        $events = EventService::since($uid, (int) $req->input('after'));
        $last = $events ? end($events)['id'] : (int) $req->input('after');
        return $this->ok(['last_id' => $last, 'events' => $events, 'server_now_ms' => Util::nowMs()]);
    }

    public function token(Request $req, array $p): Response
    {
        return $this->ok([
            'enabled' => (bool) Config::get('app.ws.enabled'),
            'url'     => Config::get('app.ws.public_url'),
            'token'   => EventService::socketToken($this->uid()),
        ]);
    }
}
