<?php
declare(strict_types=1);

namespace App\Core;

final class RateLimit
{
    /** Retourne true tant que la limite n'est pas dépassée. */
    public static function hit(string $key, int $max, int $windowSeconds): bool
    {
        $now = time();
        $cut = $now - $windowSeconds;
        $k = substr(hash('sha256', $key), 0, 40);
        Database::run(
            'INSERT INTO rate_limits (rl_key, window_start, hits) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE hits = IF(window_start < ?, 1, hits + 1),
                                     window_start = IF(window_start < ?, ?, window_start)',
            [$k, $now, $cut, $cut, $now]
        );
        return (int) Database::val('SELECT hits FROM rate_limits WHERE rl_key = ?', [$k]) <= $max;
    }
}
