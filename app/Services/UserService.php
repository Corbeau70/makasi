<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Auth, Database, HttpException, Util};

final class UserService
{
    public static function publicProfile(int $id): array
    {
        $u = Database::one(
            "SELECT u.id, u.username, u.avatar, u.created_at, u.last_seen_at, p.total_xp
             FROM users u JOIN player_progress p ON p.user_id = u.id WHERE u.id = ? AND u.status = 'active'",
            [$id]
        );
        if (!$u) {
            throw new HttpException(404, 'Joueur introuvable.', 'not_found');
        }
        $prog = ExperienceService::progress((int) $u['total_xp']);
        return [
            'id'         => (int) $u['id'],
            'username'   => $u['username'],
            'avatar'     => $u['avatar'],
            'avatar_url' => avatar_url($u['avatar']),
            'hue'        => hue_of($u['username']),
            'member_since' => $u['created_at'],
            'progress'   => $prog,
            'stats'      => StatsService::general((int) $u['id']),
            'per_game'   => StatsService::perGame((int) $u['id']),
        ];
    }

    public static function updateUsername(int $userId, string $username): void
    {
        $username = trim($username);
        if (!preg_match('/^[A-Za-z0-9_\-]{3,20}$/', $username)) {
            throw new HttpException(422, 'Pseudonyme invalide.', 'validation', ['username' => '3 à 20 caractères : lettres, chiffres, « _ » ou « - ».']);
        }
        $u = Database::one('SELECT username, username_changed_at FROM users WHERE id = ?', [$userId]);
        if ($u['username'] === $username) {
            return;
        }
        // Règle : un changement de pseudonyme tous les 30 jours
        if ($u['username_changed_at'] && Util::ts($u['username_changed_at']) > time() - 30 * 86400) {
            $when = fmt_date(gmdate('Y-m-d H:i:s', Util::ts($u['username_changed_at']) + 30 * 86400), 'd/m/Y');
            throw new HttpException(422, 'Pseudonyme modifiable une fois tous les 30 jours.', 'validation', ['username' => "Prochain changement possible le {$when}."]);
        }
        if (Database::val('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$username, $userId])) {
            throw new HttpException(422, 'Pseudonyme déjà utilisé.', 'validation', ['username' => 'Ce pseudonyme est déjà utilisé.']);
        }
        Database::run('UPDATE users SET username = ?, username_changed_at = ?, updated_at = ? WHERE id = ?', [$username, Util::now(), Util::now(), $userId]);
    }

    public static function setAvatar(int $userId, ?array $file): string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new HttpException(422, "Aucun fichier reçu ou fichier trop volumineux.", 'validation', ['avatar' => 'Choisissez une image (2 Mo maximum).']);
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new HttpException(422, 'Image trop lourde.', 'validation', ['avatar' => 'Image trop lourde (2 Mo maximum).']);
        }
        $info = @getimagesize($file['tmp_name']);
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'][$info[2] ?? 0] ?? null;
        if (!$ext) {
            throw new HttpException(422, 'Format non pris en charge.', 'validation', ['avatar' => 'Formats acceptés : JPG, PNG, WebP, GIF.']);
        }
        $dir = ROOT . '/public/uploads/avatars';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new HttpException(500, "Impossible d'enregistrer l'image.", 'upload_failed');
        }
        $old = Database::val('SELECT avatar FROM users WHERE id = ?', [$userId]);
        Database::run('UPDATE users SET avatar = ?, updated_at = ? WHERE id = ?', [$name, Util::now(), $userId]);
        if ($old && is_file($dir . '/' . $old)) {
            @unlink($dir . '/' . $old);
        }
        return $name;
    }

    public static function removeAvatar(int $userId): void
    {
        $old = Database::val('SELECT avatar FROM users WHERE id = ?', [$userId]);
        Database::run('UPDATE users SET avatar = NULL, updated_at = ? WHERE id = ?', [Util::now(), $userId]);
        if ($old && is_file(ROOT . '/public/uploads/avatars/' . $old)) {
            @unlink(ROOT . '/public/uploads/avatars/' . $old);
        }
    }

    /** Suppression de compte : anonymisation (l'historique financier reste traçable). */
    public static function deleteAccount(int $userId, string $password): void
    {
        $u = Database::one('SELECT password FROM users WHERE id = ?', [$userId]);
        if (!$u || !password_verify($password, $u['password'])) {
            throw new HttpException(422, 'Mot de passe incorrect.', 'validation', ['password' => 'Mot de passe incorrect.']);
        }
        if (GameService::activeMatchId($userId) || Database::val("SELECT 1 FROM queue_entries WHERE user_id = ? AND status = 'searching'", [$userId])) {
            throw new HttpException(409, "Terminez votre partie ou quittez la file d'attente avant de supprimer votre compte.", 'busy');
        }
        Database::transaction(function () use ($userId) {
            $now = Util::now();
            Database::run(
                "UPDATE users SET status = 'deleted', username = ?, email = ?, avatar = NULL, password = ?, updated_at = ? WHERE id = ?",
                ['supprime_' . $userId, 'supprime_' . $userId . '@deleted.invalid', AuthService::hash(bin2hex(random_bytes(16))), $now, $userId]
            );
            Database::run("UPDATE friendships SET status = 'rejected', updated_at = ? WHERE (requester_id = ? OR receiver_id = ?) AND status <> 'rejected'", [$now, $userId, $userId]);
        });
        Auth::logout();
    }
}
