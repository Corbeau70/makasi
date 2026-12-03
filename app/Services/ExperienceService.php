<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Progression et expérience (RG-002, RG-013 → RG-016).
 * Formule configurable : f(n) = 2 + 75 × (n / 85)^1.1
 * f(n) = XP nécessaires pour passer du niveau n au niveau n+1.
 */
class ExperienceService
{
    public static function xpForNext(int $level): int
    {
        return (int)max(1, round(2 + 75 * pow($level / 85, 1.1)));
    }

    public static function levelFor(int $totalXp): int
    {
        $level = 0;
        $remaining = $totalXp;
        while ($level < 300 && $remaining >= self::xpForNext($level)) {
            $remaining -= self::xpForNext($level);
            $level++;
        }
        return $level;
    }

    /** Progression relative dans le niveau courant : [xpDansNiveau, xpRequis, pourcentage]. */
    public static function progress(int $totalXp): array
    {
        $level = self::levelFor($totalXp);
        $need = self::xpForNext($level);
        $spent = 0;
        for ($i = 0; $i < $level; $i++) $spent += self::xpForNext($i);
        $inLevel = $totalXp - $spent;
        return [$inLevel, $need, min(100, (int)round($inLevel / $need * 100))];
    }

    /**
     * Attribue des XP à un joueur et retourne [nouveauNiveau, ancienNiveau].
     * Les XP ne sont attribués qu'une fois par partie (garanti par le statut match_players).
     */
    public static function award(int $userId, int $xp): array
    {
        return Database::transaction(function () use ($userId, $xp) {
            $row = Database::one('SELECT * FROM player_progress WHERE user_id = ? FOR UPDATE', [$userId]);
            if (!$row) {
                Database::insert('player_progress', ['user_id' => $userId]);
                $row = ['total_xp' => 0, 'current_level' => 0];
            }
            $oldLevel = (int)$row['current_level'];
            $totalXp = (int)$row['total_xp'] + $xp;
            $newLevel = self::levelFor($totalXp);
            Database::update('player_progress',
                ['total_xp' => $totalXp, 'current_level' => $newLevel],
                'user_id = ?', [$userId]);
            return [$newLevel, $oldLevel];
        });
    }
}
