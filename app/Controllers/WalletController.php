<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Controller, HttpException, Request, Response, Util};
use App\Models\Transaction;
use App\Services\WalletService;

final class WalletController extends Controller
{
    private function fmt(array $t): array
    {
        return [
            'id' => (int) $t['id'], 'type' => $t['type'], 'label' => tx_label($t['type']), 'sign' => tx_sign($t['type']),
            'amount' => (int) $t['amount'], 'status' => $t['status'], 'reference' => $t['reference'],
            'match_id' => $t['match_id'] ? (int) $t['match_id'] : null, 'created_at_ms' => Util::ms($t['created_at']),
        ];
    }

    public function show(Request $req, array $p): Response
    {
        return $this->ok(WalletService::summary($this->uid()));
    }

    public function transactions(Request $req, array $p): Response
    {
        $r = WalletService::transactions($this->uid(), $this->page($req), 15, $req->input('type') ?: null);
        $r['rows'] = array_map([$this, 'fmt'], $r['rows']);
        return $this->ok($r);
    }

    public function transaction(Request $req, array $p): Response
    {
        $t = Transaction::findForUser((int) $p['id'], $this->uid()) ?? throw new HttpException(404, 'Opération introuvable.', 'not_found');
        return $this->ok($this->fmt($t));
    }
}
