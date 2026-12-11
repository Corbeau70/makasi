-- =============================================================================
-- DUELO — Migration 002 : illustrations des jeux + bannières du carousel
-- À exécuter manuellement sur une base déjà installée (après 001_schema.sql).
-- =============================================================================

-- 1) Champ d'illustration sur les jeux (NULL = pas encore d'illustration -> fallback vectoriel)
ALTER TABLE `games`
  ADD COLUMN `illustration` VARCHAR(120) DEFAULT NULL AFTER `module_path`;

-- 2) Table des bannières du carousel
CREATE TABLE IF NOT EXISTS `banners` (
  `id`            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `pre_title`     VARCHAR(80)      DEFAULT NULL          COMMENT 'Petit texte introductif (pill)',
  `title`         VARCHAR(150)     NOT NULL              COMMENT 'Titre principal',
  `text`          VARCHAR(500)     DEFAULT NULL          COMMENT 'Description',
  `btn_direction` VARCHAR(255)     DEFAULT NULL          COMMENT 'Destination du bouton (ex : /boutique)',
  `btn_msg`       VARCHAR(80)      DEFAULT NULL          COMMENT 'Texte du bouton',
  `image`         VARCHAR(120)     DEFAULT NULL          COMMENT 'Nom du fichier dans public/uploads/banners/',
  `status`        ENUM('active','inactive') NOT NULL DEFAULT 'active' COMMENT 'Seules les bannières active apparaissent',
  `position`      INT              NOT NULL DEFAULT 0    COMMENT 'Ordre d affichage (croissant)',
  `created_at`    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME         DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_banners_display` (`status`, `position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
