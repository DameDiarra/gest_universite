-- ============================================================
--  gest_universite — Schéma de base de données
--  Compatible MariaDB 10.11 / MySQL 8 (XAMPP)
--  Encodage : utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS `gest_universite`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `gest_universite`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `inscriptions`;
DROP TABLE IF EXISTS `cours`;
DROP TABLE IF EXISTS `etudiants`;
DROP TABLE IF EXISTS `enseignants`;
DROP TABLE IF EXISTS `departements`;
DROP TABLE IF EXISTS `logs_activite`;
DROP TABLE IF EXISTS `utilisateurs`;
DROP TABLE IF EXISTS `administrateurs`;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
--  Administrateurs (admin_login.php, admin_dashboard.php, logs)
-- ------------------------------------------------------------
CREATE TABLE `administrateurs` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom`           VARCHAR(100) NOT NULL,
    `email`         VARCHAR(190) NOT NULL,
    `mot_de_passe`  VARCHAR(255) NOT NULL,
    `cree_le`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Utilisateurs (utilisateur.php)
-- ------------------------------------------------------------
CREATE TABLE `utilisateurs` (
    `id`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom`     VARCHAR(100) NOT NULL,
    `email`   VARCHAR(190) NOT NULL,
    `role`    VARCHAR(30)  NOT NULL DEFAULT 'etudiant',
    `cree_le` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Départements
-- ------------------------------------------------------------
CREATE TABLE `departements` (
    `id_departement`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom_departement` VARCHAR(150) NOT NULL,
    `description`     TEXT NULL,
    PRIMARY KEY (`id_departement`),
    UNIQUE KEY `uq_dep_nom` (`nom_departement`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Enseignants
-- ------------------------------------------------------------
CREATE TABLE `enseignants` (
    `id_enseignant`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom`            VARCHAR(80)  NOT NULL,
    `prenom`         VARCHAR(80)  NOT NULL,
    `email`          VARCHAR(190) NOT NULL,
    `specialite`     VARCHAR(150) NULL,
    `id_departement` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_enseignant`),
    UNIQUE KEY `uq_ens_email` (`email`),
    KEY `idx_ens_dep` (`id_departement`),
    CONSTRAINT `fk_ens_dep` FOREIGN KEY (`id_departement`)
        REFERENCES `departements` (`id_departement`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Étudiants
-- ------------------------------------------------------------
CREATE TABLE `etudiants` (
    `id_etudiants`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom_etudiants`    VARCHAR(80)  NOT NULL,
    `prenom_etudiants` VARCHAR(80)  NOT NULL,
    `date_naiss`       DATE         NOT NULL,
    `email`            VARCHAR(190) NOT NULL,
    `telephone`        VARCHAR(30)  NULL,
    `id_departement`   INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_etudiants`),
    UNIQUE KEY `uq_etu_email` (`email`),
    KEY `idx_etu_dep` (`id_departement`),
    CONSTRAINT `fk_etu_dep` FOREIGN KEY (`id_departement`)
        REFERENCES `departements` (`id_departement`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Cours
-- ------------------------------------------------------------
CREATE TABLE `cours` (
    `id_cours`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom_cours`      VARCHAR(150) NOT NULL,
    `description`    TEXT NULL,
    `coefficient`    DECIMAL(4,2) NOT NULL DEFAULT 1.00,
    `id_enseignant`  INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_cours`),
    KEY `idx_cours_ens` (`id_enseignant`),
    CONSTRAINT `fk_cours_ens` FOREIGN KEY (`id_enseignant`)
        REFERENCES `enseignants` (`id_enseignant`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Inscriptions
-- ------------------------------------------------------------
CREATE TABLE `inscriptions` (
    `id_inscription`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_etudiant`      INT UNSIGNED NOT NULL,
    `id_cours`         INT UNSIGNED NOT NULL,
    `date_inscription` DATE NOT NULL,
    `note`             DECIMAL(4,2) NULL,
    PRIMARY KEY (`id_inscription`),
    UNIQUE KEY `uq_inscription` (`id_etudiant`, `id_cours`),
    KEY `idx_ins_cours` (`id_cours`),
    CONSTRAINT `fk_ins_etu` FOREIGN KEY (`id_etudiant`)
        REFERENCES `etudiants` (`id_etudiants`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_ins_cours` FOREIGN KEY (`id_cours`)
        REFERENCES `cours` (`id_cours`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Journal d'activité (logs.php / enregistrerLog())
-- ------------------------------------------------------------
CREATE TABLE `logs_activite` (
    `id_log`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id`    INT UNSIGNED NOT NULL,
    `admin_nom`   VARCHAR(100) NOT NULL,
    `action`      VARCHAR(30)  NOT NULL,
    `table_cible` VARCHAR(50)  NOT NULL,
    `details`     TEXT NULL,
    `date_action` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_log`),
    KEY `idx_logs_date` (`date_action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  Données de démonstration
-- ============================================================

-- Admin : admin@universite.com / Admin12345
INSERT INTO `administrateurs` (`nom`, `email`, `mot_de_passe`) VALUES
('Administrateur', 'admin@universite.com', '$2y$12$k6jliF02lIFP55rXiaq42eXrCSFsBLcwYVdw8XAH/B9fkO6taeLIy');

INSERT INTO `utilisateurs` (`nom`, `email`, `role`) VALUES
('Administrateur', 'admin@universite.com', 'admin'),
('Awa Diop',       'awa.diop@universite.com', 'enseignant'),
('Moussa Ba',      'moussa.ba@universite.com', 'etudiant');

INSERT INTO `departements` (`nom_departement`, `description`) VALUES
('Informatique',        'Département des sciences informatiques et du génie logiciel.'),
('Mathématiques',       'Département de mathématiques appliquées et fondamentales.'),
('Gestion',             'Département des sciences de gestion et de l''économie.');

INSERT INTO `enseignants` (`nom`, `prenom`, `email`, `specialite`, `id_departement`) VALUES
('Diop',    'Awa',    'awa.diop@universite.com',    'Développement web',      1),
('Sarr',    'Ibrahima','ibrahima.sarr@universite.com','Bases de données',      1),
('Ndiaye',  'Fatou',  'fatou.ndiaye@universite.com','Analyse mathématique',   2),
('Fall',    'Cheikh', 'cheikh.fall@universite.com', 'Comptabilité',           3);

INSERT INTO `etudiants` (`nom_etudiants`, `prenom_etudiants`, `date_naiss`, `email`, `telephone`, `id_departement`) VALUES
('Ba',      'Moussa',  '2004-03-12', 'moussa.ba@universite.com',   '771234567', 1),
('Sow',     'Aminata', '2003-11-05', 'aminata.sow@universite.com', '772345678', 1),
('Traoré',  'Kadi',    '2005-01-22', 'kadi.traore@universite.com', '763456789', 2),
('Camara',  'Ousmane', '2004-07-30', 'ousmane.camara@universite.com','764567890', 3);

INSERT INTO `cours` (`nom_cours`, `description`, `coefficient`, `id_enseignant`) VALUES
('PHP & MySQL',        'Développement d''applications web avec PHP et MySQL.', 3.00, 1),
('Bases de données',   'Modélisation relationnelle et SQL avancé.',            2.00, 2),
('Analyse',            'Suites, limites et intégration.',                     4.00, 3),
('Comptabilité générale', 'Principes et écritures comptables.',               2.00, 4);

INSERT INTO `inscriptions` (`id_etudiant`, `id_cours`, `date_inscription`, `note`) VALUES
(1, 1, '2026-10-01', 15.50),
(1, 2, '2026-10-01', 12.00),
(2, 1, '2026-10-02', 17.25),
(2, 2, '2026-10-02', 14.75),
(3, 3, '2026-10-03', 16.00),
(4, 4, '2026-10-04', NULL);

INSERT INTO `logs_activite` (`admin_id`, `admin_nom`, `action`, `table_cible`, `details`) VALUES
(1, 'Administrateur', 'AJOUT', 'departements', 'A ajouté l''enregistrement ID: 1'),
(1, 'Administrateur', 'AJOUT', 'etudiants',    'A ajouté l''enregistrement ID: 1');
