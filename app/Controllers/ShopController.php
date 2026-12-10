<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Controller, Request, Response};
use App\Services\PaymentService;

final class ShopController extends Controller
{
    public function quote(Request $req, array $p): Response
    {
        return $this->ok(PaymentService::quote((int) $req->input('amount_xaf', 0)));
    }

    public function createOrder(Request $req, array $p): Response
    {
        $order = PaymentService::createOrder($this->uid(), (int) $req->input('amount_xaf', 0), (string) $req->input('method', ''));
        return $this->ok($order, 201);
    }

    public function orders(Request $req, array $p): Response
    {
        return $this->ok(PaymentService::orders($this->uid(), $this->page($req)));
    }

    public function order(Request $req, array $p): Response
    {
        return $this->ok(PaymentService::find((int) $p['id'], $this->uid()));
    }

    /** Simulation de réussite : le « prestataire » notifie le serveur par une confirmation signée. */
    public function simulate(Request $req, array $p): Response
    {
        return $this->ok(PaymentService::simulate($this->uid(), (int) $p['id']));
    }

    /** Webhook serveur-à-serveur des prestataires (signature vérifiée, jamais le navigateur). */
    public function webhook(Request $req, array $p): Response
    {
        $r = PaymentService::handleNotification($p['provider'], $req->rawBody(), (string) $req->header('X-Signature'));
        return $this->ok(['status' => $r['status']]);
    }
}
