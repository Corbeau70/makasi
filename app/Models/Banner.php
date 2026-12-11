<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDOException;

/** Bannières du carousel (table `banners`, migration 002). */
final class Banner
{
    /**
     * Bannières affichables : status 'active' uniquement, ordonnées par
     * `position` croissant puis par id. Les bannières inactives ne sortent jamais.
     * Tolérant : avant l'exécution de la migration 002, retourne [] (le carousel
     * reste fonctionnel avec la bannière Saison seule).
     *
     * @return array<int, array<string,mixed>>
     */
    public static function active(): array
    {
        try {
            return Database::all(
                "SELECT id, pre_title, title, text, btn_direction, btn_msg, image, position
                 FROM banners
                 WHERE status = 'active'
                 ORDER BY position ASC, id ASC"
            );
        } catch (PDOException) {
            return [];
        }
    }
}
