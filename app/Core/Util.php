<?php
declare(strict_types=1);

namespace App\Core;

final class Util
{
    public static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    public static function after(int $seconds): string
    {
        return gmdate('Y-m-d H:i:s', time() + $seconds);
    }

    /** Timestamp UNIX d'une date UTC "Y-m-d H:i:s". */
    public static function ts(?string $utc): int
    {
        if (!$utc) {
            return 0;
        }
        return (new \DateTimeImmutable($utc, new \DateTimeZone('UTC')))->getTimestamp();
    }

    public static function ms(?string $utc): ?int
    {
        return $utc ? self::ts($utc) * 1000 : null;
    }

    public static function nowMs(): int
    {
        return (int) round(microtime(true) * 1000);
    }

    public static function intOrNull(mixed $v): ?int
    {
        return $v === null ? null : (int) $v;
    }

    public static function winRate(int $wins, int $played): float
    {
        return $played > 0 ? round($wins / $played * 100, 1) : 0.0;
    }
}
