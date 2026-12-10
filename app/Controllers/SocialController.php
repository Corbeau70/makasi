<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Controller, Request, Response};
use App\Services\SocialService;

final class SocialController extends Controller
{
    public function friends(Request $req, array $p): Response
    {
        $me = $this->uid();
        return $this->ok([
            'friends' => SocialService::friends($me),
            'requests' => SocialService::requests($me),
            'invitations' => SocialService::pendingInvitations($me),
        ]);
    }

    public function requests(Request $req, array $p): Response
    {
        return $this->ok(SocialService::requests($this->uid()));
    }

    public function search(Request $req, array $p): Response
    {
        return $this->ok(SocialService::search($this->uid(), (string) $req->input('q', '')));
    }

    public function sendRequest(Request $req, array $p): Response
    {
        return $this->ok(['status' => SocialService::sendRequest($this->uid(), (int) $req->input('user_id', 0))], 201);
    }

    public function accept(Request $req, array $p): Response
    {
        SocialService::answerRequest($this->uid(), (int) $p['id'], true);
        return $this->ok([]);
    }

    public function reject(Request $req, array $p): Response
    {
        SocialService::answerRequest($this->uid(), (int) $p['id'], false);
        return $this->ok([]);
    }

    public function remove(Request $req, array $p): Response
    {
        SocialService::removeFriend($this->uid(), (int) $p['id']);
        return $this->ok([]);
    }

    public function conversation(Request $req, array $p): Response
    {
        return $this->ok(SocialService::conversation($this->uid(), (int) $p['userId'], (int) $req->input('before', 0)));
    }

    public function send(Request $req, array $p): Response
    {
        return $this->ok(SocialService::sendMessage($this->uid(), (int) $req->input('receiver_id', 0), (string) $req->input('content', '')), 201);
    }

    public function invite(Request $req, array $p): Response
    {
        return $this->ok(SocialService::invite($this->uid(), (int) $req->input('receiver_id', 0), (int) $req->input('queue_id', 0)), 201);
    }

    public function acceptInvitation(Request $req, array $p): Response
    {
        return $this->ok(SocialService::acceptInvitation($this->uid(), (int) $p['id']));
    }

    public function rejectInvitation(Request $req, array $p): Response
    {
        SocialService::rejectInvitation($this->uid(), (int) $p['id']);
        return $this->ok([]);
    }
}
