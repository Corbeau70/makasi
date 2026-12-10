<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Wallet
{
    public static function forUser(int $userId): ?array
    {
        return Database::one('SELECT * FROM wallets WHERE user_id = ?', [$userId]);
    }
}
