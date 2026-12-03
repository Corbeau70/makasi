<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__.'/storage/logs/php-error.log');

date_default_timezone_set('Africa/Libreville');
session_name('MAKASI_SESSID');
session_start();

$GLOBALS['config'] = require __DIR__.'/config/config.php';

spl_autoload_register(function (string $class): void {
    $map = [
        'App\\'   => __DIR__.'/app/',
        'Games\\' => __DIR__.'/games/',
    ];
    foreach ($map as $prefix => $base) {
        if (str_starts_with($class, $prefix)) {
            $file = $base.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
            if (is_file($file)) { require $file; return; }
        }
    }
});

require __DIR__.'/app/Core/helpers.php';

use App\Core\Router;

if (!is_file(__DIR__.'/storage/installed.lock')) {
    header('Location: '.App\Core\url('install.php'));
    exit;
}

Router::dispatch();
