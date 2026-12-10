<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Transaction
{
    public static function findForUser(int $id, int $userId): ?array
    {
        return Database::one(
            'SELECT t.* FROM wallet_transactions t JOIN wallets w ON w.id = t.wallet_id WHERE t.id = ? AND w.user_id = ?',
            [$id, $userId]
        );
    }
}
