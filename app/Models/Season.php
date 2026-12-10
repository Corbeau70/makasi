<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Season
{
    public static function active(): ?array
    {
        return Database::one("SELECT * FROM seasons WHERE status = 'active' ORDER BY id DESC LIMIT 1");
    }
}
