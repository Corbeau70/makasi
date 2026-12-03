<?php
declare(strict_types=1);

namespace App\Core;

class Controller
{
    /** Restreint la page (ou l'API) aux joueurs connectés. */
    protected function requireAuth(bool $api = false): array
    {
        $user = Auth::user();
        if (!$user) {
            if ($api || str_starts_with(Router::currentPath(), 'api/')) {
                json_response(['ok' => false, 'error' => 'Authentification requise'], 401);
            }
            flash('info', 'Connectez-vous pour accéder à cette page.');
            header('Location: '.url('connexion'));
            exit;
        }
        if ($user['status'] !== 'active') {
            if ($api || str_starts_with(Router::currentPath(), 'api/')) {
                json_response(['ok' => false, 'error' => 'Compte suspendu'], 403);
            }
            View::show('errors/suspended');
        }
        return $user;
    }

    protected function guestOnly(): void
    {
        if (Auth::check()) {
            header('Location: '.url('accueil'));
            exit;
        }
    }

    protected function view(string $view, array $data = [], ?string $layout = 'main'): never
    {
        View::show($view, $data, $layout);
    }
}
