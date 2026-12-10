-- Jeux, files d'attente (configuration initiale du CDC fonctionnel §4.4.2)
SET NAMES utf8mb4;

INSERT INTO games (name, slug, description, category, min_players, max_players, average_duration, rules, module_path, status, created_at) VALUES
('Puissance 4', 'puissance4', 'Alignez quatre jetons avant votre adversaire dans ce grand classique du duel. Chaque coup compte, chaque seconde aussi.', 'Jeux de réflexion', 2, 2, 8, 'Règles installées avec le module du jeu.', 'games/puissance4', 'active', UTC_TIMESTAMP()),
('Awalé', 'awale', 'Le célèbre jeu de semailles africain : capturez les graines de votre adversaire.', 'Jeux de stratégie', 2, 2, 15, 'Règles disponibles à la sortie du jeu.', 'games/awale', 'inactive', UTC_TIMESTAMP()),
('Dames', 'dames', 'Déplacez, capturez et promouvez vos pions en dames sur le damier.', 'Jeux de stratégie', 2, 2, 20, 'Règles disponibles à la sortie du jeu.', 'games/dames', 'inactive', UTC_TIMESTAMP()),
('Yams', 'yams', 'Lancez les dés, visez les combinaisons et battez le score de votre adversaire.', 'Jeux de dés', 2, 2, 12, 'Règles disponibles à la sortie du jeu.', 'games/yams', 'inactive', UTC_TIMESTAMP()),
('Belote', 'belote', 'Le duel de cartes par excellence : annonces, atouts et plis gagnants.', 'Jeux de cartes', 2, 2, 15, 'Règles disponibles à la sortie du jeu.', 'games/belote', 'inactive', UTC_TIMESTAMP());

INSERT INTO queues (game_id, name, min_level, entry_amount, status, created_at)
SELECT g.id, q.name, q.min_level, q.entry_amount, 'active', UTC_TIMESTAMP()
FROM games g
JOIN (
  SELECT 'F' AS name, 0 AS min_level, 1530 AS entry_amount
  UNION ALL SELECT 'E', 3, 2975
  UNION ALL SELECT 'D', 13, 5950
  UNION ALL SELECT 'C', 28, 11900
  UNION ALL SELECT 'B', 48, 23800
  UNION ALL SELECT 'A', 72, 44200
  UNION ALL SELECT 'S', 100, 85000
) q
WHERE g.slug = 'puissance4';
