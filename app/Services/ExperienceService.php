<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Config, Database, Util};

/**
 * Progression : XP et niveaux.
 * f(n) = base + scale × (n / divisor)^exponent  = XP nécessaires pour passer du niveau n au niveau n+1.
 * La formule vit uniquement ici pour pouvoir être modifiée sans toucher au reste (PA-004).
 */
final class ExperienceService
{
    private const MAX_LEVEL = 1000;

    public static function xpForNextLevel(int $level): int
    {
        $c = Config::get('app.xp_curve');
        return (int) round($c['base'] + $c['scale'] * (($level / $c['divisor']) ** $c['exponent']));
    }

    /** XP cumulés nécessaires pour ATTEINDRE un niveau donné. */
    public static function totalXpForLevel(int $level): int
    {
        $sum = 0;
        for ($n = 0; $n < $level; $n++) {
            $sum += self::xpForNextLevel($n);
        }
        return $sum;
    }

    public static function levelFromXp(int $totalXp): int
    {
        $level = 0;
        $left = $totalXp;
        while ($level < self::MAX_LEVEL) {
            $need = self::xpForNextLevel($level);
            if ($left < $need) {
                break;
            }
            $left -= $need;
            $level++;
        }
        return $level;
    }

    /** Détail de progression pour les barres XP. */
    public static function progress(int $totalXp): array
    {
        $level = self::levelFromXp($totalXp);
        $into = $totalXp - self::totalXpForLevel($level);
        $need = self::xpForNextLevel($level);
        return [
            'level'        => $level,
            'total_xp'     => $totalXp,
            'xp_into_level' => $into,
            'xp_needed'    => $need,
            'percent'      => $need > 0 ? (int) min(100, floor($into / $need * 100)) : 100,
        ];
    }

    /** Attribue les XP d'un résultat ('win' | 'draw' | 'loss'). Appelé une seule fois par partie (RewardService). */
    public static function award(int $userId, string $result): array
    {
        $xp = (int) Config::get('app.xp.' . ($result === 'win' ? 'win' : ($result === 'draw' ? 'draw' : 'loss')));
        return Database::transaction(function () use ($userId, $xp) {
            $p = Database::one('SELECT * FROM player_progress WHERE user_id = ? FOR UPDATE', [$userId]);
            $before = (int) $p['current_level'];
            $total = (int) $p['total_xp'] + $xp;
            $after = self::levelFromXp($total);
            Database::run(
                'UPDATE player_progress SET total_xp = ?, current_level = ?, updated_at = ? WHERE user_id = ?',
                [$total, $after, Util::now(), $userId]
            );
            if ($after > $before) {
                NotificationService::create($userId, 'level_up', 'Niveau ' . $after . ' atteint !', 'Continuez pour débloquer de nouvelles files.', url('/'));
                EventService::emit($userId, 'level:up', ['level' => $after]);
            }
            return ['xp' => $xp, 'level_before' => $before, 'level_after' => $after];
        });
    }
}
