<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function ok(mixed $data = [], int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function uid(): int
    {
        $id = Auth::id();
        if (!$id) {
            throw new HttpException(401, 'Authentification nécessaire.', 'unauthenticated');
        }
        return $id;
    }

    protected function page(Request $req): int
    {
        return max(1, (int) $req->input('page', 1));
    }
}
