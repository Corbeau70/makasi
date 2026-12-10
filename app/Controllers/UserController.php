<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Request, Response};
use App\Services\{StatsService, UserService};

final class UserController extends Controller
{
    public function me(Request $req, array $p): Response
    {
        return $this->ok(UserService::publicProfile($this->uid()));
    }

    public function update(Request $req, array $p): Response
    {
        UserService::updateUsername($this->uid(), (string) $req->input('username', ''));
        return $this->ok(['message' => 'Profil mis à jour.']);
    }

    /** POST (et non PUT) : PHP n'analyse pas les envois multipart en PUT. */
    public function avatar(Request $req, array $p): Response
    {
        $name = UserService::setAvatar($this->uid(), $req->files['avatar'] ?? null);
        return $this->ok(['avatar_url' => avatar_url($name)]);
    }

    public function removeAvatar(Request $req, array $p): Response
    {
        UserService::removeAvatar($this->uid());
        return $this->ok([]);
    }

    public function show(Request $req, array $p): Response
    {
        return $this->ok(UserService::publicProfile((int) $p['id']));
    }

    public function stats(Request $req, array $p): Response
    {
        $id = (int) $p['id'];
        return $this->ok(['general' => StatsService::general($id), 'per_game' => StatsService::perGame($id)]);
    }

    public function history(Request $req, array $p): Response
    {
        return $this->ok(StatsService::history($this->uid(), $this->page($req)));
    }

    public function destroy(Request $req, array $p): Response
    {
        UserService::deleteAccount($this->uid(), (string) $req->input('password', ''));
        return $this->ok(['csrf' => Auth::csrf()]);
    }
}
