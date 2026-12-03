-- ============================================================
--  MAKASI — Plateforme de jeux de société en ligne
--  Schéma MySQL 8 / MariaDB (InnoDB, utf8mb4)
--  Import possible via phpMyAdmin ou automatiquement via install.php
-- ============================================================

CREATE DATABASE IF NOT EXISTS makasi_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE makasi_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifications, match_states, rematches, game_invitations, messages,
  friendships, payments, wallet_transactions, queue_entries, match_players, matches,
  player_progress, queues, games, wallets, player_game_stats, season_player_stats,
  seasons, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- A. Utilisateurs ----------
CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  avatar VARCHAR(255) NOT NULL DEFAULT 'v1',
  status ENUM('active','suspended','deleted') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- B. Portefeuilles ----------
CREATE TABLE wallets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  balance_available BIGINT NOT NULL DEFAULT 0,
  balance_reserved BIGINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_wallet_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- C. Jeux ----------
CREATE TABLE games (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  description TEXT,
  category VARCHAR(80) NOT NULL,
  image VARCHAR(255) NOT NULL DEFAULT '',
  min_players INT NOT NULL DEFAULT 2,
  max_players INT NOT NULL DEFAULT 2,
  average_duration INT NOT NULL DEFAULT 10,
  rules LONGTEXT,
  module_path VARCHAR(255) NOT NULL DEFAULT '',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- D. Files d'attente ----------
CREATE TABLE queues (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  game_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(10) NOT NULL,
  min_level INT NOT NULL DEFAULT 0,
  entry_amount BIGINT NOT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_queue_game FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
  UNIQUE KEY uq_queue_game_name (game_id, name)
) ENGINE=InnoDB;

-- ---------- E. Progression ----------
CREATE TABLE player_progress (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  total_xp BIGINT NOT NULL DEFAULT 0,
  current_level INT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_progress_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- F. Parties ----------
CREATE TABLE matches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  game_id BIGINT UNSIGNED NOT NULL,
  queue_id BIGINT UNSIGNED NOT NULL,
  season_id BIGINT UNSIGNED NULL,
  status ENUM('waiting','starting','playing','finished','cancelled') NOT NULL DEFAULT 'playing',
  winner_id BIGINT UNSIGNED NULL,
  result ENUM('win','draw','forfeit') NULL,
  total_reward BIGINT NOT NULL DEFAULT 0,
  is_bot TINYINT(1) NOT NULL DEFAULT 0,
  started_at DATETIME NULL,
  finished_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_match_game FOREIGN KEY (game_id) REFERENCES games(id),
  CONSTRAINT fk_match_queue FOREIGN KEY (queue_id) REFERENCES queues(id),
  CONSTRAINT fk_match_winner FOREIGN KEY (winner_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_match_status (status),
  INDEX idx_match_user_lookup (status, created_at)
) ENGINE=InnoDB;

-- ---------- G. Participants ----------
CREATE TABLE match_players (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  match_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  seat TINYINT NOT NULL DEFAULT 1,
  entry_amount BIGINT NOT NULL DEFAULT 0,
  result ENUM('win','loss','draw') NULL,
  xp_earned INT NOT NULL DEFAULT 0,
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mp_match FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
  CONSTRAINT fk_mp_user FOREIGN KEY (user_id) REFERENCES users(id),
  UNIQUE KEY uq_mp_match_user (match_id, user_id)
) ENGINE=InnoDB;

-- ---------- H. Inscriptions aux files ----------
CREATE TABLE queue_entries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  queue_id BIGINT UNSIGNED NOT NULL,
  status ENUM('searching','matched','cancelled','expired') NOT NULL DEFAULT 'searching',
  reserved_amount BIGINT NOT NULL DEFAULT 0,
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_qe_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_qe_queue FOREIGN KEY (queue_id) REFERENCES queues(id),
  INDEX idx_qe_lookup (queue_id, status, joined_at),
  INDEX idx_qe_user (user_id, status)
) ENGINE=InnoDB;

-- ---------- I. Opérations financières ----------
CREATE TABLE wallet_transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wallet_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  match_id BIGINT UNSIGNED NULL,
  payment_id BIGINT UNSIGNED NULL,
  type VARCHAR(40) NOT NULL,
  amount BIGINT NOT NULL,
  status VARCHAR(30) NOT NULL,
  reference VARCHAR(120) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wt_wallet FOREIGN KEY (wallet_id) REFERENCES wallets(id) ON DELETE CASCADE,
  INDEX idx_wt_user (user_id, created_at)
) ENGINE=InnoDB;

-- ---------- J. Paiements ----------
CREATE TABLE payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(50) NOT NULL,
  provider_reference VARCHAR(150) NULL UNIQUE,
  amount_xaf BIGINT NOT NULL,
  coins_amount BIGINT NOT NULL,
  status ENUM('pending','confirmed','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  confirmed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pay_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_pay_user (user_id, status)
) ENGINE=InnoDB;

-- ---------- K. Amis ----------
CREATE TABLE friendships (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  requester_id BIGINT UNSIGNED NOT NULL,
  receiver_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_fr_req FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_fr_rec FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_friendship (requester_id, receiver_id)
) ENGINE=InnoDB;

-- ---------- L. Messages ----------
CREATE TABLE messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sender_id BIGINT UNSIGNED NOT NULL,
  receiver_id BIGINT UNSIGNED NOT NULL,
  content TEXT NOT NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_msg_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_msg_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_msg_pair (sender_id, receiver_id, created_at)
) ENGINE=InnoDB;

-- ---------- M. Invitations ----------
CREATE TABLE game_invitations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sender_id BIGINT UNSIGNED NOT NULL,
  receiver_id BIGINT UNSIGNED NOT NULL,
  game_id BIGINT UNSIGNED NOT NULL,
  queue_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','rejected','expired') NOT NULL DEFAULT 'pending',
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_inv_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_inv_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_inv_receiver (receiver_id, status)
) ENGINE=InnoDB;

-- ---------- N. Revanches ----------
CREATE TABLE rematches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  original_match_id BIGINT UNSIGNED NOT NULL,
  requester_id BIGINT UNSIGNED NOT NULL,
  opponent_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','rejected','expired','cancelled') NOT NULL DEFAULT 'pending',
  expires_at DATETIME NOT NULL,
  new_match_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rm_match FOREIGN KEY (original_match_id) REFERENCES matches(id) ON DELETE CASCADE,
  INDEX idx_rm_opponent (opponent_id, status)
) ENGINE=InnoDB;

-- ---------- O. Saisons ----------
CREATE TABLE seasons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  status ENUM('upcoming','active','archived') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- P. Statistiques saisonnières ----------
CREATE TABLE season_player_stats (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  season_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  games_played INT NOT NULL DEFAULT 0,
  victories INT NOT NULL DEFAULT 0,
  defeats INT NOT NULL DEFAULT 0,
  draws INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_sps_season FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE CASCADE,
  CONSTRAINT fk_sps_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_sps (season_id, user_id)
) ENGINE=InnoDB;

-- ---------- Q. Statistiques générales par jeu ----------
CREATE TABLE player_game_stats (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  game_id BIGINT UNSIGNED NOT NULL,
  games_played INT NOT NULL DEFAULT 0,
  victories INT NOT NULL DEFAULT 0,
  defeats INT NOT NULL DEFAULT 0,
  draws INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_pgs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_pgs_game FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
  UNIQUE KEY uq_pgs (user_id, game_id)
) ENGINE=InnoDB;

-- ---------- R. État des parties ----------
CREATE TABLE match_states (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  match_id BIGINT UNSIGNED NOT NULL UNIQUE,
  state_data JSON NOT NULL,
  current_turn_user_id BIGINT UNSIGNED NULL,
  version INT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_ms_match FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Notifications ----------
CREATE TABLE notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  type VARCHAR(40) NOT NULL,
  title VARCHAR(150) NOT NULL,
  body VARCHAR(400) NULL,
  link VARCHAR(200) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notif_user (user_id, is_read, created_at)
) ENGINE=InnoDB;
