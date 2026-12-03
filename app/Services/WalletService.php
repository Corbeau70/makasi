<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Gestion centralisée des portefeuilles de Coins.
 * Toutes les opérations sont atomiques, verrouillées et historisées (RG-009 → RG-012, RG-021).
 */
class WalletService
{
    public static function get(int $userId): array
    {
        $wallet = Database::one('SELECT * FROM wallets WHERE user_id = ?', [$userId]);
        if (!$wallet) {
            Database::insert('wallets', ['user_id' => $userId]);
            $wallet = Database::one('SELECT * FROM wallets WHERE user_id = ?', [$userId]);
        }
        return $wallet;
    }

    public static function locked(int $userId): array
    {
        return Database::one('SELECT * FROM wallets WHERE user_id = ? FOR UPDATE', [$userId]) ?? [];
    }

    private static function reference(string $prefix): string
    {
        return strtoupper($prefix.'-'.bin2hex(random_bytes(6)).'-'.time());
    }

    /** Réserve des Coins pour une inscription en file (RG-009). */
    public static function reserve(int $userId, int $amount, int $entryId): void
    {
        Database::transaction(function () use ($userId, $amount, $entryId) {
            $wallet = self::locked($userId);
            if ((int)$wallet['balance_available'] < $amount) {
                throw new \RuntimeException('Solde insuffisant.');
            }
            Database::run(
                'UPDATE wallets SET balance_available = balance_available - ?, balance_reserved = balance_reserved + ? WHERE id = ?',
                [$amount, $amount, $wallet['id']]);
            Database::insert('wallet_transactions', [
                'wallet_id' => $wallet['id'], 'user_id' => $userId,
                'type' => 'reservation', 'amount' => $amount,
                'status' => 'reserved', 'reference' => 'RSV-'.$entryId.'-'.uniqid(),
            ]);
        });
    }

    /** Libère une réservation (annulation de recherche — RG-010). */
    public static function release(int $userId, int $amount, int $entryId): void
    {
        Database::transaction(function () use ($userId, $amount, $entryId) {
            $wallet = self::locked($userId);
            Database::run(
                'UPDATE wallets SET balance_available = balance_available + ?, balance_reserved = GREATEST(0, balance_reserved - ?) WHERE id = ?',
                [$amount, $amount, $wallet['id']]);
            Database::insert('wallet_transactions', [
                'wallet_id' => $wallet['id'], 'user_id' => $userId,
                'type' => 'reservation_release', 'amount' => $amount,
                'status' => 'released', 'reference' => 'RLS-'.$entryId.'-'.uniqid(),
            ]);
        });
    }

    /** Transforme une réservation en engagement définitif (début de partie).
     *  Si les Coins n'étaient pas réservés (invitation directe), le disponible est débité. */
    public static function engage(int $userId, int $amount, int $matchId): void
    {
        Database::transaction(function () use ($userId, $amount, $matchId) {
            $wallet = self::locked($userId);
            if ((int)$wallet['balance_available'] + (int)$wallet['balance_reserved'] < $amount) {
                throw new \DomainException('Solde insuffisant pour l\'engagement.');
            }
            $fromReserved = min((int)$wallet['balance_reserved'], $amount);
            $fromAvailable = $amount - $fromReserved;
            Database::run(
                'UPDATE wallets SET balance_available = balance_available - ?, balance_reserved = balance_reserved - ? WHERE id = ?',
                [$fromAvailable, $fromReserved, $wallet['id']]);
            Database::insert('wallet_transactions', [
                'wallet_id' => $wallet['id'], 'user_id' => $userId, 'match_id' => $matchId,
                'type' => 'match_entry', 'amount' => $amount,
                'status' => 'engaged', 'reference' => self::reference('ENG').'-'.$matchId,
            ]);
        });
    }

    /** Crédite un gain, un remboursement, un achat ou une correction. */
    public static function credit(int $userId, int $amount, string $type, string $status, ?int $matchId = null, ?int $paymentId = null, ?string $reference = null): void
    {
        if ($amount <= 0) return;
        Database::transaction(function () use ($userId, $amount, $type, $status, $matchId, $paymentId, $reference) {
            $wallet = self::locked($userId);
            Database::run('UPDATE wallets SET balance_available = balance_available + ? WHERE id = ?', [$amount, $wallet['id']]);
            Database::insert('wallet_transactions', [
                'wallet_id' => $wallet['id'], 'user_id' => $userId,
                'match_id' => $matchId, 'payment_id' => $paymentId,
                'type' => $type, 'amount' => $amount, 'status' => $status,
                'reference' => $reference ?? self::reference(strtoupper(substr($type, 0, 3))),
            ]);
        });
    }

    public static function transactions(int $userId, int $limit = 40, int $offset = 0): array
    {
        return Database::all(
            'SELECT t.*, m.id AS match_ref
             FROM wallet_transactions t
             LEFT JOIN matches m ON m.id = t.match_id
             WHERE t.user_id = ?
             ORDER BY t.id DESC
             LIMIT ? OFFSET ?', [$userId, $limit, $offset]);
    }
}
