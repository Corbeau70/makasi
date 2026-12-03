<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class NotificationService
{
    public static function push(int $userId, string $type, string $title, ?string $body = null, ?string $link = null): void
    {
        Database::insert('notifications', [
            'user_id' => $userId, 'type' => $type,
            'title' => mb_substr($title, 0, 150), 'body' => $body, 'link' => $link,
        ]);
    }

    public static function latest(int $userId, int $limit = 15): array
    {
        return Database::all(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ?',
            [$userId, $limit]);
    }

    public static function unreadCount(int $userId): int
    {
        return (int)Database::value(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    public static function markAllRead(int $userId): void
    {
        Database::update('notifications', ['is_read' => 1], 'user_id = ?', [$userId]);
    }
}
