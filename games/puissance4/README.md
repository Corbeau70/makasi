# Module Puissance 4

Module de jeu indépendant, branché sur les services centraux (portefeuille, files, matchmaking, récompenses, XP, stats, classements).

| Fichier | Rôle |
|---|---|
| `config.php` | Paramètres : dimensions, chronomètre de tour, règle d'expiration, classe du moteur |
| `GameEngine.php` | Moteur de règles — implémente `App\Core\GameEngineInterface` |
| `rules.php` | Règles affichées sur la page du jeu (injectées en base par l'installateur) |

## Ajouter un nouveau jeu
1. Copier ce dossier vers `games/<slug>/` et adapter `config.php`, `GameEngine.php` et `rules.php`.
2. Insérer le jeu dans la table `games` (avec `module_path = 'games/<slug>'`) et ses files dans `queues`.
3. Ajouter l'interface de jeu côté navigateur (`public/assets/js/games/<slug>.js`) et l'illustration (`resources/views/partials/game_art.php`).

Le contrat du moteur : `initialize`, `validateAction`, `applyAction`, `getState`, `checkResult`, `getResult`.
