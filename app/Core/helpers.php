<?php
declare(strict_types=1);

use App\Core\Auth;

/** URL de base du projet (ex: /makasi/). */
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base = rtrim($dir, '/').'/';
    }
    return $base;
}

/** URL d'une route (ou d'un fichier si le chemin contient .php). */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $base = base_url();
    if ($path === '') return $base;
    if (str_contains($path, '.php')) return $base.$path;
    if (!empty($GLOBALS['config']['app']['rewrite'])) {
        return $base.$path;
    }
    return $base.'index.php?r='.rawurlencode($path);
}

function asset(string $path): string
{
    return base_url().'assets/'.ltrim($path, '/');
}

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function config(string $key, mixed $default = null): mixed
{
    $parts = explode('.', $key);
    $value = $GLOBALS['config'];
    foreach ($parts as $p) {
        if (!is_array($value) || !array_key_exists($p, $value)) return $default;
        $value = $value[$p];
    }
    return $value;
}

function coins(int $amount): string
{
    return number_format((float)$amount, 0, ',', ' ');
}

function xaf(int $amount): string
{
    return coins($amount).' FCFA';
}

function avatar_html(array $user, int $size = 40): string
{
    $preset = (string)($user['avatar'] ?? 'v1');
    if ($preset === 'bot') {
        $style = 'background:linear-gradient(135deg,#0ea5e9,#6366f1);font-size:'.($size*0.5).'px';
        $inner = '🤖';
    } else {
        $palettes = [
            'v1' => ['#8b5cf6', '#d946ef'], 'v2' => ['#0ea5e9', '#22d3ee'],
            'v3' => ['#f59e0b', '#ef4444'], 'v4' => ['#10b981', '#84cc16'],
            'v5' => ['#ec4899', '#f97316'], 'v6' => ['#6366f1', '#0ea5e9'],
        ];
        [$c1, $c2] = $palettes[$preset] ?? $palettes['v1'];
        $style = "background:linear-gradient(135deg,$c1,$c2);font-size:".($size*0.42).'px';
        $inner = e(mb_strtoupper(mb_substr((string)$user['username'], 0, 1)));
    }
    return '<span class="avatar" style="width:'.$size.'px;height:'.$size.'px;'.$style.'">'.$inner.'</span>';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        exit(json_encode(['ok' => false, 'error' => 'Session expirée, rechargez la page.']));
    }
}

function flash(?string $key = null, ?string $message = null): ?string
{
    if ($key !== null && $message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    if ($key !== null) {
        $m = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $m;
    }
    $all = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return null;
}

function current_user(): ?array
{
    return Auth::user();
}

function time_ago(string $datetime): string
{
    $ts = strtotime($datetime);
    if (!$ts) return '';
    $diff = time() - $ts;
    if ($diff < 60) return 'à l\'instant';
    if ($diff < 3600) return floor($diff / 60).' min';
    if ($diff < 86400) return floor($diff / 3600).' h';
    if ($diff < 2592000) return floor($diff / 86400).' j';
    return date('d/m/Y', $ts);
}

function json_response(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode($data, JSON_UNESCAPED_UNICODE));
}

function json_input(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : [];
}
