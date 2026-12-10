<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public string $method = 'GET';
    public string $path = '/';
    public array $query = [];
    public array $body = [];
    public array $files = [];

    public static function capture(): self
    {
        $r = new self();
        $r->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $uri = rawurldecode($uri);
        if (BASE_PATH !== '' && str_starts_with($uri, BASE_PATH)) {
            $uri = substr($uri, strlen(BASE_PATH));
        }
        // Accès direct via /public/... : on neutralise le préfixe
        if (str_starts_with($uri, '/public/') || $uri === '/public') {
            $uri = substr($uri, 7) ?: '/';
        }
        $uri = '/' . trim($uri, '/');
        $r->path = $uri;
        $r->query = $_GET;
        $ct = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($ct, 'application/json') !== false) {
            $raw = file_get_contents('php://input') ?: '';
            $json = json_decode($raw, true);
            $r->body = is_array($json) ? $json : [];
        } else {
            $r->body = $_POST;
        }
        $r->files = $_FILES;
        return $r;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function header(string $name): ?string
    {
        $k = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $_SERVER[$k] ?? null;
    }

    public function rawBody(): string
    {
        return file_get_contents('php://input') ?: '';
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public function isApi(): bool
    {
        return str_starts_with($this->path, '/api/');
    }
}
