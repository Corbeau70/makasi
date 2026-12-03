<?php
declare(strict_types=1);

namespace App\Core;

class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'main'): string
    {
        $viewFile = dirname(__DIR__, 2).'/views/'.$view.'.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException("Vue introuvable : $view");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout === null) {
            return $content;
        }
        ob_start();
        require dirname(__DIR__, 2).'/views/layouts/'.$layout.'.php';
        return (string)ob_get_clean();
    }

    public static function show(string $view, array $data = [], ?string $layout = 'main'): never
    {
        header('Content-Type: text/html; charset=utf-8');
        exit(self::render($view, $data, $layout));
    }
}
