<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class AuthService
{
    public static function findActiveUser(int $id): ?array
    {
        return Database::one(
            'SELECT u.*, w.balance_available, w.balance_reserved, p.total_xp, p.current_level
             FROM users u
             JOIN wallets w ON w.user_id = u.id
             JOIN player_progress p ON p.user_id = u.id
             WHERE u.id = ? AND u.status = "active"', [$id]);
    }

    public static function register(string $username, string $email, string $password): array
    {
        $username = trim($username);
        $email = strtolower(trim($email));

        if (mb_strlen($username) < 3 || mb_strlen($username) > 20) {
            return ['error' => 'Le pseudonyme doit contenir entre 3 et 20 caractères.'];
        }
        if (!preg_match('/^[a-zA-Z0-9_\-.ÀÂÇÉÈÊËÎÏÔÙÛÜÝàâçéèêëîïôùûüýÿ\s]+$/', $username)) {
            return ['error' => 'Le pseudonyme contient des caractères non autorisés.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'Adresse électronique invalide.'];
        }
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            return ['error' => 'Le mot de passe doit contenir au moins 8 caractères, une lettre et un chiffre.'];
        }
        if (Database::value('SELECT COUNT(*) FROM users WHERE username = ?', [$username])) {
            return ['error' => 'Ce pseudonyme est déjà utilisé.'];
        }
        if (Database::value('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) {
            return ['error' => 'Cette adresse électronique est déjà utilisée.'];
        }

        return Database::transaction(function () use ($username, $email, $password) {
            $userId = Database::insert('users', [
                'username' => $username,
                'email'    => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'avatar'   => 'v' . random_int(1, 6),
                'status'   => 'active',
            ]);
            Database::insert('wallets', ['user_id' => $userId, 'balance_available' => 3000]);
            Database::insert('player_progress', ['user_id' => $userId, 'total_xp' => 0, 'current_level' => 0]);
            NotificationService::push($userId, 'welcome',
                'Bienvenue sur MAKASI !',
                '3 000 Coins de bienvenue ont été crédités sur votre portefeuille. Bonne chance !',
                'boutique');
            return ['user_id' => $userId];
        });
    }

    public static function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $user = Database::one('SELECT * FROM users WHERE email = ? AND status = "active"', [$email]);
        if (!$user || !password_verify($password, $user['password'])) {
            usleep(400000);
            return ['error' => 'Identifiants incorrects.'];
        }
        $_SESSION['user_id'] = (int)$user['id'];
        session_regenerate_id(true);
        return ['user_id' => (int)$user['id']];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            setcookie(session_name(), '', time() - 42000, '/');
        }
        session_destroy();
    }
}
