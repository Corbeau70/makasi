<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\View;
use App\Services\AuthService;
use App\Services\ExperienceService;
use App\Services\NotificationService;

class AuthController extends Controller
{
    public function loginForm(): void
    {
        $this->guestOnly();
        $this->view('auth/login', ['title' => 'Connexion']);
    }

    public function login(): void
    {
        $this->guestOnly();
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $result = AuthService::login($email, $password);
        if (isset($result['error'])) {
            flash('error', $result['error']);
            header('Location: '.url('connexion'));
            exit;
        }
        header('Location: '.url('accueil'));
        exit;
    }

    public function registerForm(): void
    {
        $this->guestOnly();
        $this->view('auth/register', ['title' => 'Inscription']);
    }

    public function register(): void
    {
        $this->guestOnly();
        $result = AuthService::register(
            (string)($_POST['username'] ?? ''),
            (string)($_POST['email'] ?? ''),
            (string)($_POST['password'] ?? '')
        );
        if (isset($result['error'])) {
            flash('error', $result['error']);
            $_SESSION['_old'] = ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? ''];
            header('Location: '.url('inscription'));
            exit;
        }
        unset($_SESSION['_old']);
        $_SESSION['user_id'] = $result['user_id'];
        session_regenerate_id(true);
        flash('success', 'Compte créé avec succès. Bienvenue dans l\'arène !');
        header('Location: '.url('accueil'));
        exit;
    }

    public function logout(): void
    {
        AuthService::logout();
        header('Location: '.url(''));
        exit;
    }

    public function summary(): void
    {
        $user = $this->requireAuth(true);
        [$inLevel, $need, $pct] = ExperienceService::progress((int)$user['total_xp']);
        json_response([
            'ok' => true,
            'coins' => (int)$user['balance_available'],
            'reserved' => (int)$user['balance_reserved'],
            'level' => (int)$user['current_level'],
            'xp' => (int)$user['total_xp'],
            'xp_in_level' => $inLevel,
            'xp_needed' => $need,
            'xp_percent' => $pct,
            'unread_notifications' => NotificationService::unreadCount((int)$user['id']),
        ]);
    }

    public function notifications(): void
    {
        $user = $this->requireAuth(true);
        $items = array_map(function ($n) {
            return [
                'id' => (int)$n['id'], 'type' => $n['type'], 'title' => $n['title'],
                'body' => $n['body'], 'link' => $n['link'],
                'is_read' => (bool)$n['is_read'], 'ago' => time_ago($n['created_at']),
            ];
        }, NotificationService::latest((int)$user['id']));
        json_response([
            'ok' => true,
            'items' => $items,
            'unread' => NotificationService::unreadCount((int)$user['id']),
        ]);
    }

    public function notificationsRead(): void
    {
        $user = $this->requireAuth(true);
        NotificationService::markAllRead((int)$user['id']);
        json_response(['ok' => true]);
    }
}
