<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\{Auth, HttpException, Request, Response};

final class AuthMiddleware
{
    public static function require(Request $req): ?Response
    {
        if (Auth::user()) {
            return null;
        }
        if ($req->isApi()) {
            throw new HttpException(401, 'Authentification nécessaire.', 'unauthenticated');
        }
        return Response::redirect(url('connexion') . '?next=' . rawurlencode(BASE_PATH . $req->path));
    }

    public static function guest(): ?Response
    {
        return Auth::user() ? Response::redirect(url('/')) : null;
    }
}
