<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, HttpException, Request, Response};
use App\Models\Game;

final class GameController extends Controller
{
    public function index(Request $req, array $p): Response
    {
        return $this->ok(array_map([Game::class, 'format'], Game::all()));
    }

    public function search(Request $req, array $p): Response
    {
        return $this->ok(array_map([Game::class, 'format'], Game::search((string) $req->input('q', ''))));
    }

    public function show(Request $req, array $p): Response
    {
        $g = Game::bySlug($p['slug']) ?? throw new HttpException(404, 'Jeu introuvable.', 'not_found');
        return $this->ok(Game::format($g) + ['rules' => $g['rules']]);
    }

    public function queues(Request $req, array $p): Response
    {
        $g = Game::bySlug($p['slug']) ?? throw new HttpException(404, 'Jeu introuvable.', 'not_found');
        return $this->ok(Game::queues((int) $g['id'], Auth::user()));
    }
}
