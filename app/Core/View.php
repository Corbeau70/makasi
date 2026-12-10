<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $name, array $data = [], ?string $layout = 'app', int $status = 200): Response
    {
        $content = self::capture(ROOT . '/resources/views/' . $name . '.php', $data);
        if ($layout !== null) {
            $content = self::capture(ROOT . '/resources/views/layouts/' . $layout . '.php', $data + ['content' => $content]);
        }
        return Response::html($content, $status);
    }

    /** Choisit la mise en page selon que le visiteur est connecté ou non. */
    public static function page(string $name, array $data = [], int $status = 200): Response
    {
        return self::render($name, $data, Auth::user() ? 'app' : 'public', $status);
    }

    public static function partial(string $name, array $data = []): string
    {
        return self::capture(ROOT . '/resources/views/partials/' . $name . '.php', $data);
    }

    private static function capture(string $__file, array $__data): string
    {
        extract($__data, EXTR_SKIP);
        ob_start();
        try {
            include $__file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
