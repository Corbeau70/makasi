<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Request, Response, View};
use App\Services\{SocialService, StatsService, UserService, WalletService};

final class ProfileController extends Controller
{
    public function me(Request $req, array $p): Response
    {
        $uid = (int) Auth::id();
        return View::render('profile/show', [
            'title'   => 'Mon profil',
            'profile' => UserService::publicProfile($uid),
            'history' => StatsService::history($uid, $this->page($req)),
            'wallet'  => WalletService::summary($uid),
            'isMe'    => true,
            'relation' => null,
            'activeNav' => 'profile',
        ]);
    }

    public function show(Request $req, array $p): Response
    {
        $uid = (int) Auth::id();
        $id = (int) $p['id'];
        if ($id === $uid) {
            return Response::redirect(url('profil'));
        }
        $relation = 'none';
        $f = Database::one('SELECT status, requester_id FROM friendships WHERE pair_key = ?', [min($uid, $id) . '-' . max($uid, $id)]);
        if ($f && $f['status'] === 'accepted') {
            $relation = 'friend';
        } elseif ($f && $f['status'] === 'pending') {
            $relation = ((int) $f['requester_id'] === $uid) ? 'sent' : 'received';
        }
        $profile = UserService::publicProfile($id);
        return View::render('profile/show', [
            'title'   => $profile['username'],
            'profile' => $profile,
            'history' => StatsService::history($id, $this->page($req)),
            'wallet'  => null,
            'isMe'    => false,
            'relation' => $relation,
            'activeNav' => 'social',
        ]);
    }
}
