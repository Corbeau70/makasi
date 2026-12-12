# MAKASI — Plateforme de jeux de société en ligne & défis compétitifs

Plateforme web complète (PHP 8 / MySQL) de jeux de société compétitifs avec monnaie virtuelle
(**Coins**), files d'attente classées F → S, classements de saison, boutique de recharges,
messagerie et invitations entre amis.

Conforme au cahier des charges fonctionnel et technique :

| Règle | Implémentation |
|---|---|
| Taux de conversion **1 FCFA = 17 Coins** (RG-004) | `config/config.php` → `coins_per_xaf = 17` |
| 7 files d'attente F→S (0/1530, 3/2975, 13/5950, 28/11900, 48/23800, 72/44200, 100/85000) | seed `install.php` + table `queues` |
| XP : victoire 5 / nul 3 / défaite 1 (RG-013/014/015) | `app/Services/RewardService.php` |
| Formule de niveau f(n) = 2 + 75×(n/85)^1.1 (PA-004) | `app/Services/ExperienceService.php` |
| Vainqueur rafle le pot, nul = remboursement, forfait = adversaire gagne (RG-011/012) | `RewardService::settle()` |
| Portefeuille disponible / réservé / engagé, historique référencé (RG-009/010/021) | `app/Services/WalletService.php` |
| Rematch : fenêtre serveur de **6 secondes** (RG-019) | `MatchController` + `rematches` |
| Saisons de 25 jours, classement victoires puis winrate (RG-017/018) | `app/Services/RankingService.php` |
| 1 seule partie/file par joueur, comptes suspendus bloqués (RG-007/008) | `MatchmakingService` |
| Validation autoritaire côté serveur (anti-triche) | moteur `games/puissance4/GameEngine.php` |
| Aucune commission sur les récompenses (PA-010) | `RewardService::settle()` |
| Invitations au même tarif que les files (PA-005) | `SocialController::acceptInvitation()` |
| Premier jeu : **Puissance 4**, autres jeux « bientôt » (PA-009) | `games/puissance4/` + catalogue |

---

## Installation sur WampServer (local)

### 1. Prérequis
- **WampServer** (PHP ≥ 8.1 et MySQL 8 / MariaDB 10.6+ recommandés) démarré (icône verte).
- Aucune dépendance Composer ni Node.js : tout est inclus.

### 2. Copier les fichiers
Copiez le dossier **`makasi`** dans le répertoire web de WAMP :

```
C:\wamp64\www\makasi
```

### 3. Configurer la base (si besoin)
Par défaut WAMP utilise **root sans mot de passe** — aucune modification nécessaire.
Sinon, éditez `config/config.php` :

```php
'db' => [
    'host' => '127.0.0.1',
    'port' => '3306',
    'name' => 'makasi_db',
    'user' => 'root',
    'password' => '',
],
```

### 4. Lancer l'installateur
Ouvrez **http://localhost/makasi/install.php** et cliquez sur **« Installer maintenant »**.
Cela crée la base `makasi_db`, les 19 tables, les 4 jeux, les 7 files d'attente,
2 saisons et les comptes de démonstration. Le verrou `storage/installed.lock` est
créé automatiquement (l'installateur se désactive ensuite).

> Si les URLs du type `http://localhost/makasi/accueil` renvoient 404 (mod_rewrite
> désactivé), activez `rewrite_module` dans WAMP, ou passez `'rewrite' => false`
> dans `config/config.php` (les liens utilisent alors `index.php?r=...`).

### 5. Jouer
- **http://localhost/makasi/** → page d'accueil.

**Comptes de démonstration** (mot de passe : `demo1234`) :

| Compte | Email | Coins |
|---|---|---|
| Axel_241 | `axel@demo.ga` | 45 000 |
| Pamela_241 | `pamela@demo.ga` | 61 200 |

Deux navigateurs (ou une fenêtre privée) permettent de tester le duel en direct.

### Adversaire simulé « Zéphyr »
Pour tester seul : si aucune opposition humaine n'est trouvée après **10 secondes**
de recherche, le bot **Zéphyr** vous affronte automatiquement puis accepte le
rematch. Désactivable via `'bot_enabled' => false` dans `config/config.php`
(section `gameplay`).

---

## Simulation de paiements (boutique)

> ⚠️ **Les paiements sont entièrement simulés** — aucun argent réel n'est débité,
> conformément à la demande (voir aussi la section 15 du cahier des charges).

Parcours : Boutique → choisir un montant (500 à 50 000 FCFA) → opérateur
(Airtel Money / Moov Money) → commande créée en `pending` → après **4 secondes** la
transaction passe automatiquement en `confirmed` et les Coins sont crédités
(1 FCFA = 17 Coins), avec un écran de succès animé. Le crédit est **idempotent**
(impossible de créditer deux fois le même paiement).

Pour brancher un vrai agrégateur plus tard : `app/Services/PaymentService.php`
(`simulation_confirm_seconds` dans `config/config.php`).

---

## Architecture

```
makasi/
├── index.php              # Front controller MVC (routes /api/v1/* + pages)
├── install.php            # Installateur web (schéma + seed)
├── .htaccess              # Réécriture vers index.php
├── config/config.php      # Configuration (DB, économie, gameplay, paiements)
├── app/
│   ├── Core/              # Router, Database (PDO), Auth, View, helpers
│   ├── Controllers/       # Home, Auth, Game, Match, Shop, Wallet, Social…
│   └── Services/          # WalletService, MatchmakingService, RewardService,
│                          # ExperienceService, PaymentService, RankingService…
├── games/puissance4/      # Module de jeu (moteur + config) — extensible
├── database/schema.sql    # 19 tables InnoDB
├── views/                 # Vues PHP (design sombre violet glassmorphism)
├── assets/                # CSS/JS (polling temps réel ~1,5 s) + images
└── storage/               # Cache, logs, verrou d'installation (non versionné)
```

**Temps réel** : le cahier des charges technique prévoit Node.js/Socket.IO ; pour une
installation WAMP simple, cette version utilise du **polling HTTP** (~1,5 s en partie,
15 s pour la barre supérieure, 3,5 s pour le fil social) — aucun démon à lancer, tout
passe par Apache/PHP. La couche est isolée dans `assets/js/game.js` : le passage à
WebSocket n'exige que ce fichier et un serveur de sockets.

**Jeux modulaires** : chaque jeu vit dans `games/<slug>/` avec un moteur
(`initialize / validateAction / applyAction / getState / checkResult`) appelé par le
contrôleur — le Puissance 4 sert de référence. Jeux disponibles :

| Jeu | Module | Particularités |
|---|---|---|
| Puissance 4 | `games/puissance4/` | Tour par tour, chronomètre de tour, forfait après 3 dépassements |
| Shi-Fu-Mi | `games/shifumi/` | Choix simultanés (15 s), secrets jusqu'à la révélation, forfait si délai dépassé |
| Tik Tak Toe | `games/tictactoe/` | Morpion 3 × 3, tour par tour, chronomètre et forfait comme le Puissance 4 |

## Ajouter un jeu sur une base existante

Les nouveaux jeux ne nécessitent **aucune modification de schéma** (l'état de partie
est un JSON générique dans `match_states`). Sur une base déjà installée, exécutez
manuellement :

```sql
source database/seeders/20250101_120000_seed_shifumi_tictactoe.sql
```

(ou via phpMyAdmin). Le fichier est idempotent : il enregistre les jeux Shi-Fu-Mi et
Tik Tak Toe dans `games` avec leurs 7 files d'attente F → S, sans dupliquer les
lignes existantes.

## Sécurité
- Mots de passe hachés (`password_hash`), sessions PHP, jetons **CSRF** sur toutes
  les requêtes mutantes.
- Requêtes préparées PDO partout ; transactions + `SELECT … FOR UPDATE` sur les
  opérations monétaires.
- Validation serveur de chaque coup (aucune confiance dans le client).

---

© MAKASI — projet de démonstration. La monnaie « Coins » est virtuelle, sans valeur
monétaire réelle ; les paiements sont simulés.
