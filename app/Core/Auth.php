<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\AuthService;

class Auth
{
    public static function user(): ?array
    {
        static $cached = false;
        static $user = null;
        if (!$cached) {
            $cached = true;
            $id = $_SESSION['user_id'] ?? null;
            if ($id) {
                $user = AuthService::findActiveUser((int)$id);
                if (!$user) unset($_SESSION['user_id']);
            }
        }
        return $user;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }
}
