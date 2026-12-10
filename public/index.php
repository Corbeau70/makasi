<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{Auth, Request, Router};

$req = new Request();
try {
    $req = Request::capture();
    Auth::boot();
    $router = new Router();
    (require ROOT . '/routes/web.php')($router);
    (require ROOT . '/routes/api.php')($router);
    $res = $router->dispatch($req);
} catch (Throwable $e) {
    $res = error_response($e, $req);
}
$res->send();
