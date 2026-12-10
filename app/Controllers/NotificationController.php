<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Controller, Request, Response};
use App\Services\NotificationService;

final class NotificationController extends Controller
{
    public function index(Request $req, array $p): Response
    {
        $id = $this->uid();
        return $this->ok(['items' => NotificationService::list($id), 'unread' => NotificationService::unread($id)]);
    }

    public function read(Request $req, array $p): Response
    {
        NotificationService::markAllRead($this->uid());
        return $this->ok([]);
    }
}
