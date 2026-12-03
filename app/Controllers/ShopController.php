<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\PaymentService;

class ShopController extends Controller
{
    public function index(): void
    {
        $user = $this->requireAuth();
        $orders = PaymentService::history((int)$user['id']);
        $providers = config('payments.providers');
        $rate = (int)config('economy.coins_per_xaf');
        $this->view('shop/index', compact('user', 'orders', 'providers', 'rate'));
    }

    public function quote(): void
    {
        $this->requireAuth(true);
        $amount = (int)(json_input()['amount_xaf'] ?? 0);
        $error = PaymentService::validateAmount($amount);
        if ($error) json_response(['ok' => false, 'error' => $error], 422);
        json_response(['ok' => true] + PaymentService::quote($amount));
    }

    public function createOrder(): void
    {
        $user = $this->requireAuth(true);
        $input = json_input();
        $amount = (int)($input['amount_xaf'] ?? 0);
        $provider = (string)($input['provider'] ?? '');
        $error = PaymentService::validateAmount($amount);
        if ($error) json_response(['ok' => false, 'error' => $error], 422);
        $result = PaymentService::createOrder((int)$user['id'], $amount, $provider);
        if (isset($result['error'])) json_response(['ok' => false, 'error' => $result['error']], 422);
        json_response(['ok' => true] + $result);
    }

    public function paymentStatus(string $id): void
    {
        $user = $this->requireAuth(true);
        PaymentService::processPending((int)$user['id']);
        $payment = \App\Core\Database::one(
            'SELECT id, status, amount_xaf, coins_amount, provider, confirmed_at
             FROM payments WHERE id = ? AND user_id = ?', [$id, $user['id']]);
        if (!$payment) json_response(['ok' => false, 'error' => 'Transaction introuvable'], 404);
        json_response(['ok' => true] + $payment);
    }

    public function orders(): void
    {
        $user = $this->requireAuth(true);
        json_response(['ok' => true, 'orders' => PaymentService::history((int)$user['id'])]);
    }
}
