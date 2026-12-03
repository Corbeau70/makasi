<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\WalletService;

class WalletController extends Controller
{
    public function index(): void
    {
        $user = $this->requireAuth();
        $wallet = WalletService::get((int)$user['id']);
        $transactions = WalletService::transactions((int)$user['id'], 50);
        $this->view('wallet/index', compact('user', 'wallet', 'transactions'));
    }

    public function transactions(): void
    {
        $user = $this->requireAuth(true);
        json_response(['ok' => true, 'transactions' => WalletService::transactions((int)$user['id'], 50)]);
    }
}
