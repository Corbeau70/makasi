<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Boutique et achats de Coins (RG-004).
 *
 * SIMULATION LOCALE : en production, la confirmation doit provenir du
 * prestataire de paiement (webhook signé, vérification serveur). Ici, le
 * simulateur confirme automatiquement chaque paiement après un court délai,
 * puis crédite le portefeuille de façon idempotente.
 */
class PaymentService
{
    public static function quote(int $amountXaf): array
    {
        $rate = (int)config('economy.coins_per_xaf');
        return [
            'amount_xaf'  => $amountXaf,
            'coins'       => $amountXaf * $rate,
            'rate'        => $rate,
        ];
    }

    public static function validateAmount(mixed $amount): ?string
    {
        if (!is_numeric($amount) || (int)$amount < (int)config('economy.min_purchase')) {
            return 'Le montant minimum est de '.config('economy.min_purchase').' FCFA.';
        }
        if ((int)$amount > (int)config('economy.max_purchase')) {
            return 'Le montant maximum est de '.number_format((float)config('economy.max_purchase'), 0, ',', ' ').' FCFA.';
        }
        return null;
    }

    public static function createOrder(int $userId, int $amountXaf, string $provider): array
    {
        $providers = array_keys(config('payments.providers', []));
        if (!in_array($provider, $providers, true)) {
            return ['error' => 'Moyen de paiement inconnu.'];
        }
        $quote = self::quote($amountXaf);
        $reference = 'PAY-'.strtoupper(bin2hex(random_bytes(5)));
        $paymentId = Database::insert('payments', [
            'user_id' => $userId,
            'provider' => $provider,
            'provider_reference' => $reference,
            'amount_xaf' => $amountXaf,
            'coins_amount' => $quote['coins'],
            'status' => 'pending',
        ]);
        return ['payment_id' => $paymentId, 'reference' => $reference] + $quote;
    }

    /** Confirme les paiements en attente dont le délai de simulation est écoulé. */
    public static function processPending(int $userId): void
    {
        $delay = (int)config('payments.simulation_confirm_seconds');
        $pending = Database::all(
            'SELECT id FROM payments
             WHERE user_id = ? AND status = "pending"
               AND created_at <= DATE_SUB(NOW(), INTERVAL ? SECOND)',
            [$userId, $delay]);

        foreach ($pending as $p) {
            self::confirm((int)$p['id']);
        }
    }

    /** Confirmation vérifiable + crédit idempotent du portefeuille. */
    public static function confirm(int $paymentId): bool
    {
        return (bool)Database::transaction(function () use ($paymentId) {
            $payment = Database::one('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId]);
            if (!$payment || $payment['status'] !== 'pending') {
                return false;
            }
            $already = Database::value(
                'SELECT COUNT(*) FROM wallet_transactions
                 WHERE payment_id = ? AND type = "purchase_credit"', [$paymentId]);
            if ((int)$already > 0) {
                Database::update('payments', ['status' => 'confirmed', 'confirmed_at' => Database::now()], 'id = ?', [$paymentId]);
                return true;
            }
            Database::update('payments', ['status' => 'confirmed', 'confirmed_at' => Database::now()], 'id = ?', [$paymentId]);
            WalletService::credit((int)$payment['user_id'], (int)$payment['coins_amount'],
                'purchase_credit', 'confirmed', null, $paymentId,
                $payment['provider_reference']);
            NotificationService::push((int)$payment['user_id'], 'payment',
                'Achat confirmé : +'.coins((int)$payment['coins_amount']).' Coins',
                'Paiement de '.xaf((int)$payment['amount_xaf']).' confirmé via '.($payment['provider'] === 'airtel_money' ? 'Airtel Money' : 'Moov Money').'.',
                'portefeuille');
            return true;
        });
    }

    public static function history(int $userId, int $limit = 25): array
    {
        return Database::all(
            'SELECT * FROM payments WHERE user_id = ? ORDER BY id DESC LIMIT ?',
            [$userId, $limit]);
    }
}
