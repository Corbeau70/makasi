<?php
declare(strict_types=1);

namespace App\Core;

use App\Middleware\{AuthMiddleware, RateLimitMiddleware};

final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, array $handler, array $middleware = []): void
    {
        $regex = preg_replace_callback(
            '#\{(\w+)(?::([^}]+))?\}#',
            fn(array $m) => '(?P<' . $m[1] . '>' . ($m[2] ?? '[^/]+') . ')',
            $pattern
        );
        $this->routes[] = [
            'method'  => $method,
            'regex'   => '#^' . $regex . '$#u',
            'handler' => $handler,
            'mw'      => $middleware,
        ];
    }

    public function get(string $p, array $h, array $mw = []): void { $this->add('GET', $p, $h, $mw); }
    public function post(string $p, array $h, array $mw = []): void { $this->add('POST', $p, $h, $mw); }
    public function put(string $p, array $h, array $mw = []): void { $this->add('PUT', $p, $h, $mw); }
    public function delete(string $p, array $h, array $mw = []): void { $this->add('DELETE', $p, $h, $mw); }

    public function dispatch(Request $req): Response
    {
        foreach ($this->routes as $r) {
            if ($r['method'] !== $req->method || !preg_match($r['regex'], $req->path, $m)) {
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

            // CSRF automatique pour les écritures API (sauf webhooks / appels internes)
            if ($req->isApi() && $req->method !== 'GET' && !in_array('nocsrf', $r['mw'], true)) {
                if (!Auth::checkCsrf($req->header('X-CSRF-Token'))) {
                    throw new HttpException(403, 'Session expirée. Rechargez la page puis réessayez.', 'csrf');
                }
            }
            foreach ($r['mw'] as $spec) {
                $out = $this->runMiddleware($spec, $req);
                if ($out instanceof Response) {
                    return $out;
                }
            }
            [$class, $method] = $r['handler'];
            return (new $class())->$method($req, $params);
        }
        throw new HttpException(404, 'Page introuvable.', 'not_found');
    }

    private function runMiddleware(string $spec, Request $req): ?Response
    {
        $p = explode(':', $spec);
        switch ($p[0]) {
            case 'auth':
                return AuthMiddleware::require($req);
            case 'guest':
                return AuthMiddleware::guest();
            case 'rate':   // rate:nom:max:fenêtre(s)
                RateLimitMiddleware::handle($req, $p[1], (int) $p[2], (int) $p[3]);
                return null;
            case 'internal':
                $secret = (string) Config::get('app.ws.secret');
                if (!hash_equals($secret, (string) $req->header('X-Internal-Secret'))) {
                    throw new HttpException(403, 'Accès interdit.', 'forbidden');
                }
                return null;
        }
        return null;
    }
}
