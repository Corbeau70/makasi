<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Registre des modules de jeu. Chaque jeu est un module indépendant
 * respectant le contrat technique du cahier des charges :
 * initialize(), validateAction(), applyAction(), getState(), checkResult(), getResult().
 */
class GameRegistry
{
    public static function engine(string $modulePath): ?object
    {
        $segments = explode('/', trim($modulePath, '/'));
        $variants = [
            implode('\\', $segments),
            implode('\\', array_map('ucfirst', $segments)),
        ];
        foreach ($variants as $variant) {
            $class = 'Games\\'.$variant.'\\GameEngine';
            if (class_exists($class)) {
                return new $class();
            }
        }
        return null;
    }
}
