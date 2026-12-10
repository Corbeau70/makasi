<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Database, Util};

final class NotificationService
{
    public static function create(int $userId, string $type, string $title, string $body = '', ?string $link = null): void
    {
        Database::run(
            'INSERT INTO notifications (user_id, type, title, body, link, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$userId, $type, mb_substr($title, 0, 150), mb_substr($body, 0, 500), $link, Util::now()]
        );
        EventService::emit($userId, 'notification:new', ['type' => $type, 'title' => $title, 'body' => $body, 'link' => $link]);
    }

    public static function unread(int $userId): int
    {
        return (int) Database::val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    public static function list(int $userId, int $limit = 20): array
    {
        $rows = Database::all(
            'SELECT id, type, title, body, link, read_at, created_at FROM notifications
             WHERE user_id = ? ORDER BY id DESC LIMIT ' . (int) $limit,
            [$userId]
        );
        foreach ($rows as &$r) {
            $r['created_at_ms'] = Util::ms($r['created_at']);
            $r['unread'] = $r['read_at'] === null;
            unset($r['read_at'], $r['created_at']);
        }
        return $rows;
    }

    public static function markAllRead(int $userId): void
    {
        Database::run('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL', [Util::now(), $userId]);
    }
}
