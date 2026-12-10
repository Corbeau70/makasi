<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;

final class Database
{
    private static ?PDO $pdo = null;
    private static int $depth = 0;
    private static array $afterCommit = [];

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = Config::get('database');
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['name']);
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            self::$pdo->exec("SET time_zone = '+00:00'");
            // READ COMMITTED : pas de verrous d'intervalle (évite les deadlocks de matchmaking)
            self::$pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        }
        return self::$pdo;
    }

    public static function q(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $r = self::q($sql, $params)->fetch();
        return $r === false ? null : $r;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::q($sql, $params)->fetchAll();
    }

    public static function val(string $sql, array $params = []): mixed
    {
        $v = self::q($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function run(string $sql, array $params = []): int
    {
        return self::q($sql, $params)->rowCount();
    }

    public static function insert(string $sql, array $params = []): int
    {
        self::q($sql, $params);
        return (int) self::pdo()->lastInsertId();
    }

    public static function isDuplicate(\Throwable $e): bool
    {
        return $e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1062;
    }

    /** Transaction ré-entrante avec nouvelle tentative en cas de deadlock. */
    public static function transaction(callable $fn, int $attempts = 3): mixed
    {
        if (self::$depth > 0) {
            return $fn();
        }
        for ($i = 1; ; $i++) {
            $pdo = self::pdo();
            self::$depth = 1;
            self::$afterCommit = [];
            $pdo->beginTransaction();
            try {
                $result = $fn();
                $pdo->commit();
                self::$depth = 0;
                $callbacks = self::$afterCommit;
                self::$afterCommit = [];
                foreach ($callbacks as $cb) {
                    try {
                        $cb();
                    } catch (\Throwable $e) {
                        error_log('[afterCommit] ' . $e->getMessage());
                    }
                }
                return $result;
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                self::$depth = 0;
                self::$afterCommit = [];
                $code = $e instanceof PDOException ? (int) ($e->errorInfo[1] ?? 0) : 0;
                if ($i < $attempts && in_array($code, [1213, 1205], true)) {
                    usleep(random_int(20000, 90000));
                    continue;
                }
                throw $e;
            }
        }
    }

    /** Exécute $fn après le commit de la transaction courante (ou tout de suite hors transaction). */
    public static function afterCommit(callable $fn): void
    {
        if (self::$depth === 0) {
            $fn();
        } else {
            self::$afterCommit[] = $fn;
        }
    }

    public static function lock(string $name, int $timeout = 3): bool
    {
        return (int) self::val('SELECT GET_LOCK(?, ?)', [$name, $timeout]) === 1;
    }

    public static function unlock(string $name): void
    {
        self::val('SELECT RELEASE_LOCK(?)', [$name]);
    }
}
