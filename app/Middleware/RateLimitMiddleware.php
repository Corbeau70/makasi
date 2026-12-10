<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\{Auth, HttpException, RateLimit, Request};

final class RateLimitMiddleware
{
    public static function handle(Request $req, string $name, int $max, int $window): void
    {
        $who = Auth::id() ?? $req->ip();
        if (!RateLimit::hit($name . ':' . $who, $max, $window)) {
            throw new HttpException(429, 'Trop de requêtes. Patientez un instant.', 'rate_limited');
        }
    }
}
