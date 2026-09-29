-- ============================================================
-- Base de données : syndic_db
-- Application de gestion de syndic de copropriété
-- ============================================================

CREATE DATABASE IF NOT EXISTS `syndic_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `syndic_db`;

-- 1. Table des copropriétaires
CREATE TABLE IF NOT EXISTS `coproprietaires` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `prenom` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `telephone` VARCHAR(30) NULL,
    `adresse` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Table des immeubles (résidences gérées par le syndic)
CREATE TABLE IF NOT EXISTS `immeubles` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(150) NOT NULL,
    `adresse` VARCHAR(255) NOT NULL,
    `code_postal` VARCHAR(20) NOT NULL,
    `ville` VARCHAR(100) NOT NULL,
    `nombre_etages` INT UNSIGNED NOT NULL DEFAULT 1,
    `nombre_lots` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Table des lots
CREATE TABLE IF NOT EXISTS `lots` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `immeuble_id` INT UNSIGNED NOT NULL,
    `coproprietaire_id` INT UNSIGNED NULL,
    `numero` VARCHAR(50) NOT NULL,
    `type` ENUM('appartement', 'parking', 'cave', 'local_commercial', 'autre') NOT NULL DEFAULT 'appartement',
    `etage` INT NULL,
    `tantiemes` INT UNSIGNED NOT NULL DEFAULT 0,
    `superficie` DECIMAL(8, 2) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_lots_immeuble` FOREIGN KEY (`immeuble_id`) REFERENCES `immeubles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_lots_coproprietaire` FOREIGN KEY (`coproprietaire_id`) REFERENCES `coproprietaires` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. Table des appels de fonds
CREATE TABLE IF NOT EXISTS `appels_fonds` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `coproprietaire_id` INT UNSIGNED NOT NULL,
    `immeuble_id` INT UNSIGNED NULL,
    `titre` VARCHAR(150) NOT NULL,
    `montant` DECIMAL(10, 2) NOT NULL,
    `montant_global` DECIMAL(10, 2) NULL,
    `tantiemes_total` INT UNSIGNED NULL,
    `date_emission` DATE NOT NULL,
    `date_echeance` DATE NOT NULL,
    `statut` ENUM('en_attente', 'paye', 'en_retard', 'annule') NOT NULL DEFAULT 'en_attente',
    `description` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_appels_coproprietaire` FOREIGN KEY (`coproprietaire_id`) REFERENCES `coproprietaires` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_appels_immeuble` FOREIGN KEY (`immeuble_id`) REFERENCES `immeubles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5. Table des dépenses (frais de copropriété / travaux / charges)
CREATE TABLE IF NOT EXISTS `depenses` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `immeuble_id` INT UNSIGNED NOT NULL,
    `titre` VARCHAR(150) NOT NULL,
    `categorie` ENUM('maintenance', 'travaux', 'assurance', 'eau_electricite', 'honoraires', 'autre') NOT NULL DEFAULT 'maintenance',
    `montant` DECIMAL(10, 2) NOT NULL,
    `date_depense` DATE NOT NULL,
    `justificatif` VARCHAR(255) NULL,
    `description` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_depenses_immeuble` FOREIGN KEY (`immeuble_id`) REFERENCES `immeubles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. Table des paiements / encaissements
CREATE TABLE IF NOT EXISTS `paiements` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `coproprietaire_id` INT UNSIGNED NOT NULL,
    `appel_fonds_id` INT UNSIGNED NULL,
    `montant` DECIMAL(10, 2) NOT NULL,
    `date_paiement` DATE NOT NULL,
    `mode_paiement` ENUM('virement', 'cheque', 'especes', 'prelevement', 'autre') NOT NULL DEFAULT 'virement',
    `reference` VARCHAR(100) NULL,
    `remarques` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_paiements_coproprietaire` FOREIGN KEY (`coproprietaire_id`) REFERENCES `coproprietaires` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_paiements_appel` FOREIGN KEY (`appel_fonds_id`) REFERENCES `appels_fonds` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- Données de test initiales (facultatives pour mise en route)
-- ============================================================

INSERT INTO `coproprietaires` (`id`, `nom`, `prenom`, `email`, `telephone`, `adresse`) VALUES
(1, 'Dupont', 'Jean', 'jean.dupont@email.com', '06 12 34 56 78', '12 Avenue des Fleurs, 75016 Paris'),
(2, 'Martin', 'Sophie', 'sophie.martin@email.com', '06 98 76 54 32', '45 Rue de la Paix, 75002 Paris'),
(3, 'Benali', 'Karim', 'karim.benali@email.com', '07 11 22 33 44', '8 Boulevard Victor Hugo, 92110 Clichy')
ON DUPLICATE KEY UPDATE `nom`=VALUES(`nom`);

INSERT INTO `immeubles` (`id`, `nom`, `adresse`, `code_postal`, `ville`, `nombre_etages`, `nombre_lots`) VALUES
(1, 'Résidence Les Érables', '14 Rue de la Liberté', '75011', 'Paris', 4, 12),
(2, 'Le Belvédère', '27 Rue Principale', '92100', 'Boulogne-Billancourt', 5, 8)
ON DUPLICATE KEY UPDATE `nombre_etages`=VALUES(`nombre_etages`);

INSERT INTO `lots` (`id`, `immeuble_id`, `coproprietaire_id`, `numero`, `type`, `etage`, `tantiemes`, `superficie`) VALUES
(1, 1, 1, 'Lot 101', 'appartement', 1, 85, 68.50),
(2, 1, 1, 'PK 04', 'parking', -1, 15, 12.00),
(3, 1, 2, 'Lot 202', 'appartement', 2, 120, 95.00),
(4, 2, 3, 'Lot 301', 'appartement', 3, 150, 110.00)
ON DUPLICATE KEY UPDATE `numero`=VALUES(`numero`);

INSERT INTO `appels_fonds` (`id`, `coproprietaire_id`, `immeuble_id`, `titre`, `montant`, `date_emission`, `date_echeance`, `statut`, `description`) VALUES
(1, 1, 1, 'Charges Q1 2026', 450.00, '2026-01-01', '2026-01-31', 'paye', 'Appel de fonds pour charges courantes premier trimestre 2026'),
(2, 2, 1, 'Charges Q1 2026', 620.00, '2026-01-01', '2026-01-31', 'paye', 'Appel de fonds pour charges courantes premier trimestre 2026'),
(3, 3, 2, 'Fonds de travaux Alur', 320.00, '2026-02-15', '2026-03-31', 'en_attente', 'Cotisation annuelle fonds travaux')
ON DUPLICATE KEY UPDATE `titre`=VALUES(`titre`);

INSERT INTO `depenses` (`id`, `immeuble_id`, `titre`, `categorie`, `montant`, `date_depense`, `justificatif`, `description`) VALUES
(1, 1, 'Entretien ascenseur', 'maintenance', 540.00, '2026-01-10', NULL, 'Contrat de maintenance trimestrielle'),
(2, 1, 'Éclairage parties communes', 'eau_electricite', 185.40, '2026-02-05', NULL, 'Facture d\'électricité parties communes'),
(3, 2, 'Assurance multirisque immeuble', 'assurance', 1250.00, '2026-01-20', NULL, 'Prime annuelle assurance copropriété')
ON DUPLICATE KEY UPDATE `titre`=VALUES(`titre`);

INSERT INTO `paiements` (`id`, `coproprietaire_id`, `appel_fonds_id`, `montant`, `date_paiement`, `mode_paiement`, `reference`, `remarques`) VALUES
(1, 1, 1, 450.00, '2026-01-15', 'virement', 'VIR-2026-001', 'Règlement appel Q1 2026'),
(2, 2, 2, 620.00, '2026-01-20', 'cheque', 'CHQ-8849102', 'Règlement appel Q1 2026')
ON DUPLICATE KEY UPDATE `montant`=VALUES(`montant`);

-- ============================================================
-- 7. Table des utilisateurs (authentification et rôles)
-- ============================================================
CREATE TABLE IF NOT EXISTS `utilisateurs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `prenom` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `mot_de_passe` VARCHAR(255) NOT NULL,
    `role` ENUM('ADMIN', 'SYNDIC', 'PROPRIETAIRE') NOT NULL DEFAULT 'PROPRIETAIRE',
    `statut` ENUM('actif', 'inactif') NOT NULL DEFAULT 'actif',
    `derniere_connexion` DATETIME NULL DEFAULT NULL,
    `date_creation` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Comptes de test : mot de passe commun password123
INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`) VALUES
(1, 'Admin', 'Système', 'admin@test.com', '$2y$10$p4GvOk8saKGdJeyeaH40zOE4x8p7NIiGu3a6yMRJM28Cfev//A06W', 'ADMIN'),
(2, 'Syndic', 'Cabinet', 'syndic@test.com', '$2y$10$IxwZN9ayFEq6zh7OPXIHDewM8o.1QFAuuQc6/d17pFak7Fg9Y83ty', 'SYNDIC'),
(3, 'Durand', 'Claire', 'proprio@test.com', '$2y$10$.0RT6W6WyeuxBvN.RjUqI.rEJuSY2yranjthkh/HBZ5pDTImc5uj2', 'PROPRIETAIRE')
ON DUPLICATE KEY UPDATE `role` = VALUES(`role`);

-- Copropriétaire rattaché au compte PROPRIETAIRE de démonstration (même adresse email)
INSERT INTO `coproprietaires` (`id`, `nom`, `prenom`, `email`, `telephone`, `adresse`) VALUES
(4, 'Durand', 'Claire', 'proprio@test.com', '06 45 78 12 90', '3 Rue des Lilas, 92100 Boulogne-Billancourt')
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);

INSERT INTO `lots` (`id`, `immeuble_id`, `coproprietaire_id`, `numero`, `type`, `etage`, `tantiemes`, `superficie`) VALUES
(6, 2, 4, 'Lot 402', 'appartement', 4, 130, 88.00)
ON DUPLICATE KEY UPDATE `numero` = VALUES(`numero`);

INSERT INTO `appels_fonds` (`id`, `coproprietaire_id`, `immeuble_id`, `titre`, `montant`, `date_emission`, `date_echeance`, `statut`) VALUES
(9, 4, 2, 'Charges générales T4 2025', 310.00, '2025-10-01', '2025-10-31', 'paye'),
(10, 4, 2, 'Charges générales T1 2026', 380.00, '2026-01-05', '2026-02-05', 'en_attente')
ON DUPLICATE KEY UPDATE `titre` = VALUES(`titre`);

INSERT INTO `paiements` (`id`, `coproprietaire_id`, `appel_fonds_id`, `montant`, `date_paiement`, `mode_paiement`, `reference`, `remarques`) VALUES
(4, 4, 9, 310.00, '2025-10-12', 'virement', 'VIR-2025-118', 'Règlement des charges du 4e trimestre 2025')
ON DUPLICATE KEY UPDATE `montant` = VALUES(`montant`);

-- ============================================================
-- 8. Table des réclamations / demandes des copropriétaires
--    Créées depuis l'espace propriétaire, traitées par le syndic
-- ============================================================
CREATE TABLE IF NOT EXISTS `reclamations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `coproprietaire_id` INT UNSIGNED NOT NULL,
    `immeuble_id` INT UNSIGNED NULL,
    `lot_id` INT UNSIGNED NULL,
    `type_demande` ENUM('panne', 'fuite', 'comptabilite', 'administratif', 'autre') NOT NULL DEFAULT 'autre',
    `description` TEXT NOT NULL,
    `statut` ENUM('nouvelle', 'en_cours', 'traitee', 'rejetee') NOT NULL DEFAULT 'nouvelle',
    `reponse` TEXT NULL,
    `traite_par` INT UNSIGNED NULL,
    `date_creation` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `date_traitement` DATETIME NULL DEFAULT NULL,
    CONSTRAINT `fk_reclamations_coproprietaire` FOREIGN KEY (`coproprietaire_id`) REFERENCES `coproprietaires` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_reclamations_immeuble` FOREIGN KEY (`immeuble_id`) REFERENCES `immeubles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_reclamations_lot` FOREIGN KEY (`lot_id`) REFERENCES `lots` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_reclamations_utilisateur` FOREIGN KEY (`traite_par`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 9. Table des documents de copropriété (PV d'AG, règlements, attestations)
--    Publiés par le syndic, consultables par les copropriétaires concernés
CREATE TABLE IF NOT EXISTS `documents` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `immeuble_id` INT UNSIGNED NULL,
    `titre` VARCHAR(150) NOT NULL,
    `type` ENUM('pv_ag', 'reglement', 'attestation', 'compte_rendu', 'justificatif', 'autre') NOT NULL DEFAULT 'autre',
    `date_document` DATE NOT NULL,
    `fichier` VARCHAR(255) NULL,
    `lien_externe` VARCHAR(500) NULL,
    `description` VARCHAR(255) NULL,
    `visible_proprietaires` TINYINT(1) NOT NULL DEFAULT 1,
    `ajoute_par` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_documents_immeuble` FOREIGN KEY (`immeuble_id`) REFERENCES `immeubles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_documents_utilisateur` FOREIGN KEY (`ajoute_par`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Historique de démonstration : une demande traitée et une demande en attente
INSERT INTO `reclamations` (`id`, `coproprietaire_id`, `immeuble_id`, `lot_id`, `type_demande`, `description`, `statut`, `reponse`, `traite_par`, `date_creation`, `date_traitement`) VALUES
(1, 4, 2, 6, 'panne', "L'éclairage du hall du 4e étage ne fonctionne plus depuis le 20/12.", 'traitee', 'Intervention réalisée : ampoule LED et détecteur de présence remplacés.', 2, '2025-12-21 09:12:00', '2025-12-23 16:40:00'),
(2, 2, 1, 3, 'fuite', "Traces d'humidité au plafond de la cage d'escalier entre le 1er et le 2e étage.", 'nouvelle', NULL, NULL, '2026-01-08 18:05:00', NULL)
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);
