<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Auth, Config, Database, HttpException, RateLimit, Util};

final class AuthService
{
    public static function hash(string $password): string
    {
        return password_hash($password, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
    }

    public static function passwordError(string $pw): ?string
    {
        if (strlen($pw) < 8 || strlen($pw) > 72) {
            return 'Le mot de passe doit contenir entre 8 et 72 caractères.';
        }
        if (!preg_match('/[a-z]/', $pw) || !preg_match('/[A-Z]/', $pw) || !preg_match('/\d/', $pw)) {
            return 'Utilisez au moins une minuscule, une majuscule et un chiffre.';
        }
        return null;
    }

    public static function absoluteUrl(string $path): string
    {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
    }

    /** Inscription : compte + portefeuille + progression (niveau 0) + statistiques initiales, en une transaction. */
    public static function register(array $in, string $ip): array
    {
        if (!RateLimit::hit('register:' . $ip, 10, 3600)) {
            throw new HttpException(429, "Trop d'inscriptions depuis cette adresse. Réessayez plus tard.", 'rate_limited');
        }
        $username = trim((string) ($in['username'] ?? ''));
        $email = strtolower(trim((string) ($in['email'] ?? '')));
        $pw = (string) ($in['password'] ?? '');
        $fields = [];

        if (!preg_match('/^[A-Za-z0-9_\-]{3,20}$/', $username)) {
            $fields['username'] = '3 à 20 caractères : lettres, chiffres, « _ » ou « - ».';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $fields['email'] = 'Adresse électronique invalide.';
        }
        if ($err = self::passwordError($pw)) {
            $fields['password'] = $err;
        }
        if ($pw !== (string) ($in['password_confirm'] ?? '')) {
            $fields['password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }
        if (empty($in['accept_terms'])) {
            $fields['accept_terms'] = "Vous devez accepter les conditions d'utilisation.";
        }
        if (!$fields) {
            if (Database::val('SELECT 1 FROM users WHERE username = ?', [$username])) {
                $fields['username'] = 'Ce pseudonyme est déjà utilisé.';
            }
            if (Database::val('SELECT 1 FROM users WHERE email = ?', [$email])) {
                $fields['email'] = 'Cette adresse est déjà utilisée.';
            }
        }
        if ($fields) {
            throw new HttpException(422, 'Veuillez corriger les champs signalés.', 'validation', $fields);
        }

        $season = RankingService::ensureActive();
        $token = bin2hex(random_bytes(20));
        try {
            $userId = Database::transaction(function () use ($username, $email, $pw, $season, $token) {
                $now = Util::now();
                $id = Database::insert(
                    "INSERT INTO users (username, email, password, status, last_seen_at, created_at, updated_at) VALUES (?, ?, ?, 'active', ?, ?, ?)",
                    [$username, $email, self::hash($pw), $now, $now, $now]
                );
                Database::run('INSERT INTO wallets (user_id, balance_available, balance_reserved, created_at, updated_at) VALUES (?, 0, 0, ?, ?)', [$id, $now, $now]);
                Database::run('INSERT INTO player_progress (user_id, total_xp, current_level, updated_at) VALUES (?, 0, 0, ?)', [$id, $now]);
                foreach (Database::all("SELECT id FROM games WHERE status = 'active'") as $g) {
                    Database::run('INSERT INTO player_game_stats (user_id, game_id) VALUES (?, ?)', [$id, $g['id']]);
                }
                Database::run('INSERT INTO season_player_stats (season_id, user_id) VALUES (?, ?)', [$season['id'], $id]);
                Database::run(
                    'INSERT INTO email_verifications (user_id, token, expires_at, created_at) VALUES (?, ?, ?, ?)',
                    [$id, $token, Util::after(86400 * 2), $now]
                );
                return $id;
            });
        } catch (\PDOException $e) {
            if (Database::isDuplicate($e)) {
                throw new HttpException(422, 'Pseudonyme ou adresse déjà utilisés.', 'validation', ['username' => 'Pseudonyme ou adresse déjà utilisés.']);
            }
            throw $e;
        }

        $link = self::absoluteUrl('verification/' . $token);
        self::sendMail($email, 'Vérifiez votre adresse électronique', "Bienvenue sur " . Config::get('app.name') . " !\nConfirmez votre adresse : {$link}\n");
        Auth::login($userId);
        return ['user_id' => $userId, 'verification_url' => Config::get('app.features.mail_simulation') ? $link : null];
    }

    /** Envoi d'e-mail : en simulation, le message est écrit dans storage/logs/mail.log. */
    public static function sendMail(string $to, string $subject, string $body): void
    {
        if (Config::get('app.features.mail_simulation')) {
            @file_put_contents(
                ROOT . '/storage/logs/mail.log',
                '[' . gmdate('c') . "] À : {$to}\nObjet : {$subject}\n{$body}\n----\n",
                FILE_APPEND | LOCK_EX
            );
            return;
        }
        @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, "Content-Type: text/plain; charset=UTF-8\r\n");
    }

    public static function resendVerification(int $userId): ?string
    {
        $u = Database::one('SELECT email, email_verified_at FROM users WHERE id = ?', [$userId]);
        if (!$u || $u['email_verified_at']) {
            throw new HttpException(409, 'Adresse déjà vérifiée.', 'already_verified');
        }
        $token = bin2hex(random_bytes(20));
        Database::run('INSERT INTO email_verifications (user_id, token, expires_at, created_at) VALUES (?, ?, ?, ?)', [$userId, $token, Util::after(86400 * 2), Util::now()]);
        $link = self::absoluteUrl('verification/' . $token);
        self::sendMail($u['email'], 'Vérifiez votre adresse électronique', "Confirmez votre adresse : {$link}\n");
        return Config::get('app.features.mail_simulation') ? $link : null;
    }

    public static function verifyEmail(string $token): bool
    {
        $v = Database::one('SELECT * FROM email_verifications WHERE token = ?', [$token]);
        if (!$v || $v['used_at'] || Util::ts($v['expires_at']) < time()) {
            return false;
        }
        Database::transaction(function () use ($v) {
            Database::run('UPDATE email_verifications SET used_at = ? WHERE id = ?', [Util::now(), $v['id']]);
            Database::run('UPDATE users SET email_verified_at = ?, updated_at = ? WHERE id = ? AND email_verified_at IS NULL', [Util::now(), Util::now(), $v['user_id']]);
        });
        return true;
    }

    public static function login(string $email, string $password, string $ip): void
    {
        $email = strtolower(trim($email));
        if (!RateLimit::hit('login:' . $ip . ':' . $email, 8, 300)) {
            throw new HttpException(429, 'Trop de tentatives de connexion. Réessayez dans quelques minutes.', 'rate_limited');
        }
        $u = Database::one('SELECT * FROM users WHERE email = ?', [$email]);
        if (!$u || $u['status'] === 'deleted' || !password_verify($password, $u['password'])) {
            throw new HttpException(401, 'Adresse électronique ou mot de passe incorrect.', 'invalid_credentials');
        }
        if ($u['status'] === 'suspended') {
            throw new HttpException(403, 'Ce compte est suspendu. Contactez le support.', 'suspended');
        }
        if (Config::get('app.features.email_verification') && !$u['email_verified_at']) {
            throw new HttpException(403, "Vérifiez votre adresse électronique avant de vous connecter.", 'email_unverified');
        }
        if (password_needs_rehash($u['password'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) {
            Database::run('UPDATE users SET password = ? WHERE id = ?', [self::hash($password), $u['id']]);
        }
        Auth::login((int) $u['id']);
    }

    public static function changePassword(int $userId, string $current, string $new, string $confirm): void
    {
        $u = Database::one('SELECT password FROM users WHERE id = ?', [$userId]);
        $fields = [];
        if (!$u || !password_verify($current, $u['password'])) {
            $fields['current_password'] = 'Mot de passe actuel incorrect.';
        }
        if ($err = self::passwordError($new)) {
            $fields['new_password'] = $err;
        }
        if ($new !== $confirm) {
            $fields['new_password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }
        if ($fields) {
            throw new HttpException(422, 'Veuillez corriger les champs signalés.', 'validation', $fields);
        }
        Database::run('UPDATE users SET password = ?, updated_at = ? WHERE id = ?', [self::hash($new), Util::now(), $userId]);
    }

    /** Données du joueur connecté (barre supérieure + état d'activité). */
    public static function me(array $u): array
    {
        $id = (int) $u['id'];
        $prog = ExperienceService::progress((int) $u['total_xp']);
        return [
            'user' => [
                'id'            => $id,
                'username'      => $u['username'],
                'avatar_url'    => avatar_url($u['avatar']),
                'hue'           => hue_of($u['username']),
                'level'         => $prog['level'],
                'xp_total'      => $prog['total_xp'],
                'xp_into_level' => $prog['xp_into_level'],
                'xp_needed'     => $prog['xp_needed'],
                'xp_percent'    => $prog['percent'],
                'email_verified' => $u['email_verified_at'] !== null,
            ],
            'wallet'               => WalletService::summary($id),
            'unread_notifications' => NotificationService::unread($id),
            'unread_messages'      => SocialService::unreadCount($id),
            'pending_requests'     => SocialService::pendingCount($id),
            'activity'             => MatchmakingService::current($id),
            'csrf'                 => Auth::csrf(),
        ];
    }
}
