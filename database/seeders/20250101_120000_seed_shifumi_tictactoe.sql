-- ============================================================
--  MAKASI — Seeder : données initiales Shi-Fu-Mi et Tik Tak Toe
--  À exécuter manuellement sur la base existante (phpMyAdmin ou CLI MySQL).
--  Idempotent : les lignes déjà présentes ne sont pas dupliquées.
-- ============================================================
USE makasi_db;

-- ---------- Jeu : Shi-Fu-Mi ----------
INSERT INTO games (name, slug, category, description, image, min_players, max_players,
                   average_duration, rules, module_path, status)
SELECT 'Shi-Fu-Mi', 'shifumi', 'Réflexion',
       'Le duel le plus rapide de la plateforme. Pierre, Papier ou Ciseaux : un seul choix, pas de retour arrière, révélation simultanée.',
       'assets/img/games/shifumi.svg', 2, 2, 3,
       'Chaque joueur choisit secrètement l''un des trois coups : Pierre, Papier ou Ciseaux.\nLes deux choix sont révélés simultanément à la fin du délai.\nLa pierre bat les ciseaux, les ciseaux battent le papier, le papier bat la pierre.\nDeux choix identiques entraînent une égalité.\nChaque joueur dispose de 15 secondes pour valider son choix ; un joueur sans choix à l''expiration perd par forfait (égalité si aucun des deux n''a choisi).\nLe choix est enregistré et verrouillé côté serveur : impossible de le modifier ou de le découvrir avant la révélation.',
       'shifumi', 'active'
WHERE NOT EXISTS (SELECT 1 FROM games WHERE slug = 'shifumi');

-- ---------- Jeu : Tik Tak Toe (morpion) ----------
INSERT INTO games (name, slug, category, description, image, min_players, max_players,
                   average_duration, rules, module_path, status)
SELECT 'Tik Tak Toe', 'tictactoe', 'Réflexion',
       'Le morpion classique en duel compétitif : alignez trois symboles avant votre adversaire sur la grille 3 × 3.',
       'assets/img/games/tictactoe.svg', 2, 2, 5,
       'Les deux joueurs s''affrontent sur une grille de 3 × 3 cases.\nLe joueur 1 joue avec les X, le joueur 2 avec les O, en alternance stricte.\nÀ chaque tour, chaque joueur place son symbole sur une case libre.\nLe premier à aligner trois symboles identiques horizontalement, verticalement ou en diagonale remporte la partie.\nSi les neuf cases sont remplies sans alignement, la partie est déclarée nulle.\nUn chronomètre de réflexion est appliqué à chaque tour : après plusieurs dépassements, la partie est perdue par forfait.',
       'tictactoe', 'active'
WHERE NOT EXISTS (SELECT 1 FROM games WHERE slug = 'tictactoe');

-- ---------- Files d'attente (grille officielle F → S) ----------
INSERT INTO queues (game_id, name, min_level, entry_amount, status)
SELECT g.id, q.name, q.min_level, q.entry_amount, 'active'
FROM games g
JOIN (
  SELECT 'F' AS name, 0   AS min_level, 1530  AS entry_amount UNION ALL
  SELECT 'E', 3,   2975  UNION ALL
  SELECT 'D', 13,  5950  UNION ALL
  SELECT 'C', 28,  11900 UNION ALL
  SELECT 'B', 48,  23800 UNION ALL
  SELECT 'A', 72,  44200 UNION ALL
  SELECT 'S', 100, 85000
) q
WHERE g.slug IN ('shifumi', 'tictactoe')
  AND NOT EXISTS (
    SELECT 1 FROM queues existing
    WHERE existing.game_id = g.id AND existing.name = q.name
  );

-- Vérification rapide : 2 jeux actifs et 14 files créées
SELECT g.slug, g.status, COUNT(q.id) AS queues
FROM games g LEFT JOIN queues q ON q.game_id = g.id
WHERE g.slug IN ('shifumi', 'tictactoe')
GROUP BY g.id, g.slug, g.status;
