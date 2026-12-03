<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\AuthService;
use App\Services\ExperienceService;

class ProfileController extends Controller
{
    public function index(): void
    {
        $user = $this->requireAuth();
        [$inLevel, $need, $pct] = ExperienceService::progress((int)$user['total_xp']);

        $global = Database::one(
            'SELECT SUM(games_played) played, SUM(victories) wins, SUM(defeats) losses, SUM(draws) draws
             FROM player_game_stats WHERE user_id = ?', [$user['id']]);

        $perGame = Database::all(
            'SELECT s.*, g.name, g.slug, g.image
             FROM player_game_stats s JOIN games g ON g.id = s.game_id
             WHERE s.user_id = ? ORDER BY s.games_played DESC', [$user['id']]);

        $history = Database::all(
            'SELECT m.id, m.status, m.result, m.created_at, m.finished_at,
                    g.name AS game_name, q.name AS queue_name,
                    mp.entry_amount, mp.result AS my_result, mp.xp_earned,
                    opp.username AS opponent, opp.avatar AS opponent_avatar
             FROM match_players mp
             JOIN matches m ON m.id = mp.match_id
             JOIN games g ON g.id = m.game_id
             JOIN queues q ON q.id = m.queue_id
             LEFT JOIN match_players mpo ON mpo.match_id = m.id AND mpo.user_id <> mp.user_id
             LEFT JOIN users opp ON opp.id = mpo.user_id
             WHERE mp.user_id = ?
             ORDER BY m.id DESC LIMIT 25', [$user['id']]);

        $wallet = Database::one('SELECT * FROM wallets WHERE user_id = ?', [$user['id']]);

        $this->view('profile/index', compact(
            'user', 'inLevel', 'need', 'pct', 'global', 'perGame', 'history', 'wallet'
        ));
    }

    public function update(): void
    {
        $user = $this->requireAuth(true);
        csrf_check();
        $username = trim((string)($_POST['username'] ?? ''));
        $avatar = (string)($_POST['avatar'] ?? '');
        if (mb_strlen($username) < 3 || mb_strlen($username) > 20) {
            json_response(['ok' => false, 'error' => 'Pseudonyme invalide (3 à 20 caractères).'], 422);
        }
        if (!in_array($avatar, ['v1','v2','v3','v4','v5','v6'], true)) {
            $avatar = $user['avatar'];
        }
        $exists = Database::value('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$username, $user['id']]);
        if ((int)$exists > 0) {
            json_response(['ok' => false, 'error' => 'Ce pseudonyme est déjà utilisé.'], 409);
        }
        Database::update('users', ['username' => $username, 'avatar' => $avatar], 'id = ?', [$user['id']]);
        json_response(['ok' => true, 'message' => 'Profil mis à jour.']);
    }

    public function updatePassword(): void
    {
        $user = $this->requireAuth(true);
        csrf_check();
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $row = Database::one('SELECT password FROM users WHERE id = ?', [$user['id']]);
        if (!password_verify($current, $row['password'])) {
            json_response(['ok' => false, 'error' => 'Mot de passe actuel incorrect.'], 422);
        }
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
            json_response(['ok' => false, 'error' => 'Le nouveau mot de passe doit contenir 8 caractères, une lettre et un chiffre.'], 422);
        }
        Database::update('users', ['password' => password_hash($new, PASSWORD_DEFAULT)], 'id = ?', [$user['id']]);
        json_response(['ok' => true, 'message' => 'Mot de passe modifié.']);
    }
}
