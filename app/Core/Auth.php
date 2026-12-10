<?php
declare(strict_types=1);

namespace App\Core;

/** Session sécurisée (cookie HttpOnly, SameSite) + jeton CSRF. */
final class Auth
{
    private static ?int $uid = null;
    private static ?array $user = null;
    private static bool $loaded = false;

    private static function open(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_name('DUELO_SID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    /** Lit la session puis la ferme aussitôt (évite le blocage des requêtes parallèles). */
    public static function boot(): void
    {
        self::open();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(24));
        }
        self::$uid = isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : null;
        session_write_close();
    }

    public static function csrf(): string
    {
        return (string) ($_SESSION['csrf'] ?? '');
    }

    public static function checkCsrf(?string $token): bool
    {
        return $token !== null && $token !== '' && hash_equals(self::csrf(), $token);
    }

    public static function login(int $userId): void
    {
        self::open();
        session_regenerate_id(true);
        $_SESSION['uid'] = $userId;
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
        session_write_close();
        self::$uid = $userId;
        self::$user = null;
        self::$loaded = false;
    }

    public static function logout(): void
    {
        self::open();
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
        session_write_close();
        self::$uid = null;
        self::$user = null;
        self::$loaded = true;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int) $u['id'] : null;
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        if (!self::$uid) {
            return null;
        }
        $u = Database::one(
            'SELECT u.*, p.total_xp, p.current_level FROM users u
             LEFT JOIN player_progress p ON p.user_id = u.id WHERE u.id = ?',
            [self::$uid]
        );
        if (!$u || $u['status'] !== 'active') {
            return null;
        }
        unset($u['password']);
        // Présence : mise à jour au plus toutes les 15 secondes
        if (!$u['last_seen_at'] || Util::ts($u['last_seen_at']) < time() - 15) {
            Database::run('UPDATE users SET last_seen_at = ? WHERE id = ?', [Util::now(), $u['id']]);
        }
        self::$user = $u;
        return $u;
    }
}
