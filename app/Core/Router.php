<?php
declare(strict_types=1);

namespace App\Core;

class Router
{
    private static array $routes = [];

    public static function add(string $method, string $pattern, string $handler): void
    {
        self::$routes[] = [$method, trim($pattern, '/'), $handler];
    }

    public static function get(string $pattern, string $handler): void
    {
        self::add('GET', $pattern, $handler);
    }

    public static function post(string $pattern, string $handler): void
    {
        self::add('POST', $pattern, $handler);
    }

    public static function currentPath(): string
    {
        if (isset($_GET['r']) && is_string($_GET['r'])) {
            return trim($_GET['r'], '/');
        }
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $uri = trim($uri, '/');
        if (str_starts_with($uri, 'index.php')) {
            $uri = '';
        }
        return $uri;
    }

    public static function dispatch(): void
    {
        static $registered = false;
        if (!$registered) {
            $registered = true;
            self::registerRoutes();
        }

        $path = self::currentPath();
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'HEAD') $method = 'GET';

        foreach (self::$routes as [$m, $pattern, $handler]) {
            $regex = '#^'.preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern).'$#u';
            if ($m === $method && preg_match($regex, $path, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                [$class, $action] = explode('@', $handler);
                $controller = new $class();
                try {
                    $controller->$action(...array_values($params));
                } catch (\Throwable $e) {
                    self::handleError($e);
                }
                return;
            }
        }

        http_response_code(404);
        if (str_starts_with($path, 'api/')) {
            json_response(['ok' => false, 'error' => 'Route introuvable'], 404);
        }
        View::show('errors/404', [], 'main');
    }

    private static function handleError(\Throwable $e): void
    {
        error_log('[MAKASI] '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
        $isApi = str_starts_with(self::currentPath(), 'api/');
        if ($isApi) {
            json_response(['ok' => false, 'error' => 'Erreur interne du serveur'], 500);
        }
        http_response_code(500);
        View::show('errors/500', ['message' => config('app.debug') ? $e->getMessage() : null], 'main');
    }

    private static function registerRoutes(): void
    {
        // Pages
        self::get('', 'App\Controllers\HomeController@landing');
        self::get('accueil', 'App\Controllers\HomeController@dashboard');
        self::get('connexion', 'App\Controllers\AuthController@loginForm');
        self::post('connexion', 'App\Controllers\AuthController@login');
        self::get('inscription', 'App\Controllers\AuthController@registerForm');
        self::post('inscription', 'App\Controllers\AuthController@register');
        self::get('deconnexion', 'App\Controllers\AuthController@logout');
        self::post('deconnexion', 'App\Controllers\AuthController@logout');
        self::get('jeu/{slug}', 'App\Controllers\GameController@show');
        self::get('salle-attente', 'App\Controllers\GameController@waitingRoom');
        self::get('partie/{id}', 'App\Controllers\MatchController@show');
        self::get('boutique', 'App\Controllers\ShopController@index');
        self::get('portefeuille', 'App\Controllers\WalletController@index');
        self::get('profil', 'App\Controllers\ProfileController@index');
        self::post('profil', 'App\Controllers\ProfileController@update');
        self::post('profil/mot-de-passe', 'App\Controllers\ProfileController@updatePassword');
        self::get('social', 'App\Controllers\SocialController@index');
        self::get('classement', 'App\Controllers\RankingController@index');

        // API v1
        self::get('api/v1/me/summary', 'App\Controllers\AuthController@summary');
        self::get('api/v1/notifications', 'App\Controllers\AuthController@notifications');
        self::post('api/v1/notifications/read', 'App\Controllers\AuthController@notificationsRead');

        self::get('api/v1/games/search', 'App\Controllers\GameController@search');
        self::post('api/v1/queues/{id}/join', 'App\Controllers\GameController@joinQueue');
        self::get('api/v1/queues/current', 'App\Controllers\GameController@currentEntry');
        self::post('api/v1/queues/cancel', 'App\Controllers\GameController@cancelQueue');

        self::get('api/v1/matches/{id}/state', 'App\Controllers\MatchController@state');
        self::post('api/v1/matches/{id}/action', 'App\Controllers\MatchController@action');
        self::post('api/v1/matches/{id}/abandon', 'App\Controllers\MatchController@abandon');
        self::post('api/v1/matches/{id}/rematch', 'App\Controllers\MatchController@requestRematch');
        self::get('api/v1/rematches/pending', 'App\Controllers\MatchController@pendingRematch');
        self::post('api/v1/rematches/{id}/accept', 'App\Controllers\MatchController@acceptRematch');
        self::post('api/v1/rematches/{id}/reject', 'App\Controllers\MatchController@rejectRematch');

        self::post('api/v1/shop/quote', 'App\Controllers\ShopController@quote');
        self::post('api/v1/shop/orders', 'App\Controllers\ShopController@createOrder');
        self::get('api/v1/shop/orders', 'App\Controllers\ShopController@orders');
        self::get('api/v1/payments/{id}/status', 'App\Controllers\ShopController@paymentStatus');

        self::get('api/v1/wallet/transactions', 'App\Controllers\WalletController@transactions');

        self::get('api/v1/friends', 'App\Controllers\SocialController@friendsData');
        self::get('api/v1/social/feed', 'App\Controllers\SocialController@feed');
        self::post('api/v1/friends/requests', 'App\Controllers\SocialController@sendRequest');
        self::post('api/v1/friends/requests/{id}/accept', 'App\Controllers\SocialController@acceptRequest');
        self::post('api/v1/friends/requests/{id}/reject', 'App\Controllers\SocialController@rejectRequest');
        self::get('api/v1/messages', 'App\Controllers\SocialController@messages');
        self::post('api/v1/messages', 'App\Controllers\SocialController@sendMessage');
        self::post('api/v1/invitations', 'App\Controllers\SocialController@sendInvitation');
        self::post('api/v1/invitations/{id}/accept', 'App\Controllers\SocialController@acceptInvitation');
        self::post('api/v1/invitations/{id}/reject', 'App\Controllers\SocialController@rejectInvitation');
        self::get('api/v1/users/search', 'App\Controllers\SocialController@searchUsers');

        self::get('api/v1/ranking/current', 'App\Controllers\RankingController@currentApi');
    }
}
