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

/**
 * Bibliothèque d'icõnes SVG inline (style contour homogène, 24x24).
 * Usage : <?= icon('home') ?> ou <?= icon('cart', 'ico-lg') ?>
 */
function icon(string $name, string $class = ''): string
{
    static $icons = [
        'home'      => '<path d="M3 11l9-8 9 8"/><path d="M5 9.6V20a1 1 0 0 0 1 1h4.2v-6.2h3.6V21H18a1 1 0 0 0 1-1V9.6"/>',
        'trophy'    => '<path d="M8 21h8"/><path d="M12 17.5V21"/><path d="M7 4h10v5.2A5 5 0 0 1 12 14a5 5 0 0 1-5-4.8z"/><path d="M7 6H4a3 3 0 0 0 3.2 3.9"/><path d="M17 6h3a3 3 0 0 1-3.2 3.9"/>',
        'users'     => '<circle cx="9" cy="8" r="3.4"/><path d="M2.8 19.5c.9-3.1 3.3-4.8 6.2-4.8s5.3 1.7 6.2 4.8"/><path d="M15.6 4.9a3.4 3.4 0 0 1 0 6.2"/><path d="M17.3 14.9c1.9.8 3.2 2.3 3.9 4.6"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c1.1-3.9 4-5.9 7.5-5.9s6.4 2 7.5 5.9"/>',
        'cart'      => '<circle cx="9.4" cy="19.6" r="1.5"/><circle cx="17" cy="19.6" r="1.5"/><path d="M3 4h2.2l2.3 11h10.1L20 8H6.1"/>',
        'bell'      => '<path d="M6.2 9.5a5.8 5.8 0 0 1 11.6 0c0 4.7 1.8 5.8 1.8 5.8H4.4s1.8-1.1 1.8-5.8"/><path d="M10 19.5a2.1 2.1 0 0 0 4 0"/>',
        'coin'      => '<circle cx="12" cy="12" r="8.6"/><path d="M12 7v10"/><path d="M14.9 9c-.5-1-1.6-1.7-2.9-1.7-1.6 0-2.9.9-2.9 2.2 0 2.9 5.8 1.8 5.8 4.7 0 1.3-1.3 2.3-2.9 2.3-1.3 0-2.4-.7-2.9-1.7"/>',
        'star'      => '<path d="M12 3.4l2.6 5.3 5.9.9-4.3 4.1 1 5.9-5.2-2.8-5.2 2.8 1-5.9L3.5 9.6l5.9-.9z"/>',
        'crown'     => '<path d="M3.5 8.5L8 11.5 12 5.5l4 6 4.5-3L19 18.5H5z"/>',
        'logout'    => '<path d="M9.5 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3.5"/><path d="M15.5 8l4 4-4 4"/><path d="M19.5 12H9.5"/>',
        'gamepad'   => '<path d="M6.2 9.2h4.2M8.3 7.1v4.2"/><path d="M16.6 8.4h.01M14.4 10.6h.01"/><path d="M17.3 5.5H6.7c-2.4 0-3.9 1.7-4.2 4.1l-.6 4.8C1.6 17.1 3.2 19 5.6 19c1.6 0 2.7-.9 3.5-2.1h5.8c.8 1.2 1.9 2.1 3.5 2.1 2.4 0 4-1.9 3.7-4.6l-.6-4.8c-.3-2.4-1.8-4.1-4.2-4.1z"/>',
        'play'      => '<path d="M7.5 5.2v13.6a.6.6 0 0 0 .9.5l11-6.8a.6.6 0 0 0 0-1L8.4 4.7a.6.6 0 0 0-.9.5z"/>',
        'search'    => '<circle cx="11" cy="11" r="6.8"/><path d="M20 20l-3.8-3.8"/>',
        'clock'     => '<circle cx="12" cy="12" r="8.6"/><path d="M12 7.2v5l3.4 2"/>',
        'plus'      => '<path d="M12 5.5v13M5.5 12h13"/>',
        'check'     => '<path d="M4.5 12.8l4.6 4.4L19.5 6.8"/>',
        'x'         => '<path d="M6 6l12 12M18 6L6 18"/>',
        'arrow-right' => '<path d="M4.5 12h14.5"/><path d="M13.5 6.5L19 12l-5.5 5.5"/>',
        'message'   => '<path d="M21 11.6a8.4 8.4 0 0 1-8.5 8.3c-1.5 0-2.9-.4-4.1-1L3 20l1.2-5A8.4 8.4 0 1 1 21 11.6z"/>',
        'megaphone' => '<path d="M3 10.4v3.2a1 1 0 0 0 1 1h2.4L11 18.8V5.2L6.4 9.4H4a1 1 0 0 0-1 1z"/><path d="M14.5 8.3c2.4.6 3.9 2 3.9 3.7s-1.5 3.1-3.9 3.7"/><path d="M6.4 14.6v4.6"/>',
        'flame'     => '<path d="M12 3.2s5.2 4.6 5.2 9.6a5.2 5.2 0 0 1-10.4 0c0-2 .9-3.9 2.2-5.4.2 1.4.8 2.4 1.8 3 .1-2.5.6-5.1 1.2-7.2z"/>',
        'sparkles'  => '<path d="M11 4.5l1.4 4.1 4.1 1.4-4.1 1.4L11 15.5 9.6 11.4 5.5 10l4.1-1.4z"/><path d="M18.5 14.5l.9 2.1 2.1.9-2.1.9-.9 2.1-.9-2.1-2.1-.9 2.1-.9z"/>',
        'target'    => '<circle cx="12" cy="12" r="8.6"/><circle cx="12" cy="12" r="4.6"/><circle cx="12" cy="12" r="1"/>',
        'lock'      => '<rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>',
        'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.2-1.6l2-1.5-2-3.4-2.3 1a7 7 0 0 0-2.7-1.6L13.5 2h-3l-.3 2.9a7 7 0 0 0-2.7 1.6l-2.3-1-2 3.4 2 1.5a7 7 0 0 0 0 3.2l-2 1.5 2 3.4 2.3-1a7 7 0 0 0 2.7 1.6l.3 2.9h3l.3-2.9a7 7 0 0 0 2.7-1.6l2.3 1 2-3.4-2-1.5c.1-.5.2-1 .2-1.6z"/>',
        'wallet'    => '<path d="M3.5 7.5A2.5 2.5 0 0 1 6 5h11.5a1 1 0 0 1 1 1v2"/><rect x="3.5" y="8" width="17" height="11" rx="2.2"/><path d="M16.5 13.5h.01"/>',
        'robot'     => '<rect x="5" y="8" width="14" height="11" rx="2.5"/><path d="M12 8V4.8"/><circle cx="12" cy="3.6" r="1.2"/><circle cx="9.2" cy="12.8" r="1"/><circle cx="14.8" cy="12.8" r="1"/><path d="M9.5 16h5"/>',
        'chevron-left'  => '<path d="M14.5 5.5L8 12l6.5 6.5"/>',
        'chevron-right' => '<path d="M9.5 5.5L16 12l-6.5 6.5"/>',
        'send'      => '<path d="M20.5 3.5L10 14"/><path d="M20.5 3.5L14 20.5l-4-6.5-6.5-4z"/>',
        'gift'      => '<rect x="4" y="10.5" width="16" height="9.5" rx="1.5"/><path d="M12 10.5V20"/><path d="M4 10.5h16"/><path d="M12 10.5S10.8 5.5 8.4 5.5a2.2 2.2 0 0 0 0 5M12 10.5s1.2-5 3.6-5a2.2 2.2 0 0 1 0 5"/>',
        'shield'    => '<path d="M12 3l7.5 2.8v5.4c0 4.6-3.2 8-7.5 9.8-4.3-1.8-7.5-5.2-7.5-9.8V5.8z"/>',
    ];

    $path = $icons[$name] ?? $icons['star'];
    $cls = 'ico' . ($class !== '' ? ' ' . $class : '');
    return '<svg class="'.$cls.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$path.'</svg>';
}
