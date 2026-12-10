<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Config, Database, Util};

/**
 * Bus d'événements temps réel.
 * Chaque événement est enregistré en base (lecture par polling : /api/v1/events)
 * ET poussé au service Node.js/Socket.IO quand il est démarré.
 * Le site reste donc entièrement fonctionnel sans Node.js.
 */
final class EventService
{
    public static function emit(int|array $userIds, string $event, array $payload = []): void
    {
        $ids = array_values(array_unique(array_map('intval', (array) $userIds)));
        if (!$ids) {
            return;
        }
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $now = Util::now();
        $targets = [];
        foreach ($ids as $id) {
            $rowId = Database::insert(
                'INSERT INTO realtime_events (user_id, event, payload, created_at) VALUES (?, ?, ?, ?)',
                [$id, $event, $json, $now]
            );
            $targets[] = ['user_id' => $id, 'id' => $rowId];
        }
        if (Config::get('app.ws.enabled')) {
            Database::afterCommit(static fn() => self::push($targets, $event, $payload));
        }
        if (random_int(1, 150) === 1) {
            Database::run('DELETE FROM realtime_events WHERE created_at < ?', [gmdate('Y-m-d H:i:s', time() - 3600)]);
        }
    }

    /** Poussée best-effort vers Node.js (ignorée si le service est arrêté). */
    private static function push(array $targets, string $event, array $payload): void
    {
        $flag = ROOT . '/storage/cache/ws_down';
        if (is_file($flag) && time() - (int) filemtime($flag) < 20) {
            return;
        }
        $secret = (string) Config::get('app.ws.secret');
        $ctx = stream_context_create(['http' => [
            'method'        => 'POST',
            'header'        => "Content-Type: application/json\r\nX-Internal-Secret: {$secret}\r\n",
            'content'       => json_encode(['targets' => $targets, 'event' => $event, 'payload' => $payload]),
            'timeout'       => 0.4,
            'ignore_errors' => true,
        ]]);
        $r = @file_get_contents(rtrim((string) Config::get('app.ws.internal_url'), '/') . '/internal/emit', false, $ctx);
        if ($r === false) {
            @touch($flag);
        } elseif (is_file($flag)) {
            @unlink($flag);
        }
    }

    public static function latestId(int $userId): int
    {
        return (int) Database::val('SELECT COALESCE(MAX(id), 0) FROM realtime_events WHERE user_id = ?', [$userId]);
    }

    public static function since(int $userId, int $afterId): array
    {
        $rows = Database::all(
            'SELECT id, event, payload FROM realtime_events WHERE user_id = ? AND id > ? ORDER BY id LIMIT 50',
            [$userId, $afterId]
        );
        return array_map(static fn(array $r) => [
            'id'      => (int) $r['id'],
            'event'   => $r['event'],
            'payload' => json_decode($r['payload'], true) ?: [],
        ], $rows);
    }

    /** Jeton court signé pour la connexion Socket.IO (vérifié par Node sans accès base). */
    public static function socketToken(int $userId): string
    {
        $exp = time() + 6 * 3600;
        $payload = $userId . '.' . $exp;
        return $payload . '.' . hash_hmac('sha256', $payload, (string) Config::get('app.ws.secret'));
    }
}
