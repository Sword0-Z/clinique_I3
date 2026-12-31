-- ============================================================================
-- TP DREAMWEAVER - IST Campus Gounghin (Licence 3 RIT, 2026-2027)
-- Script 01 : Création de la base de données et des tables (3FN, InnoDB)
-- SGBD cible : MySQL 8.x / MariaDB 10.4+
-- ============================================================================

-- Suppression préalable optionnelle pour réinitialisation propre (à décommenter si besoin)
-- DROP DATABASE IF EXISTS clinique_l3;

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS clinique_l3
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE clinique_l3;

-- ----------------------------------------------------------------------------
-- Table : patients
-- Contient les informations d'identification des patients de la clinique.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS patients (
    id_patient     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(100) NOT NULL,
    prenom         VARCHAR(100) NOT NULL,
    date_naissance DATE NOT NULL,
    sexe           ENUM('M', 'F') NOT NULL,
    telephone      VARCHAR(30) NOT NULL,
    adresse        VARCHAR(255) NOT NULL,
    INDEX idx_patients_nom_prenom (nom, prenom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table : medecins
-- Contient le répertoire des médecins exerçant dans la clinique.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS medecins (
    id_medecin INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    prenom     VARCHAR(100) NOT NULL,
    specialite VARCHAR(120) NOT NULL,
    telephone  VARCHAR(30) NOT NULL,
    INDEX idx_medecins_nom_prenom (nom, prenom),
    INDEX idx_medecins_specialite (specialite)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table : consultations
-- Enregistre chaque acte médical entre un patient et un médecin.
-- Clés étrangères en ON DELETE RESTRICT pour empêcher la suppression d'un
-- patient ou d'un médecin ayant déjà des consultations.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS consultations (
    id_consultation   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_patient        INT UNSIGNED NOT NULL,
    id_medecin        INT UNSIGNED NOT NULL,
    date_consultation DATETIME NOT NULL,
    diagnostic        TEXT NULL,
    traitement        TEXT NULL,
    montant           DECIMAL(10, 2) NOT NULL,
    CONSTRAINT chk_consultation_montant CHECK (montant >= 0),
    CONSTRAINT fk_consultation_patient
        FOREIGN KEY (id_patient) REFERENCES patients(id_patient)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_consultation_medecin
        FOREIGN KEY (id_medecin) REFERENCES medecins(id_medecin)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_consultations_patient (id_patient),
    INDEX idx_consultations_medecin (id_medecin),
    INDEX idx_consultations_date (date_consultation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table : paiements
-- Enregistre les règlements (complets ou partiels) associés aux consultations.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS paiements (
    id_paiement     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_consultation INT UNSIGNED NOT NULL,
    montant_paye    DECIMAL(10, 2) NOT NULL,
    date_paiement   DATETIME NOT NULL,
    mode_paiement   ENUM('Espèces', 'Orange Money') NOT NULL,
    CONSTRAINT chk_paiement_montant CHECK (montant_paye > 0),
    CONSTRAINT fk_paiement_consultation
        FOREIGN KEY (id_consultation) REFERENCES consultations(id_consultation)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_paiements_consultation (id_consultation),
    INDEX idx_paiements_date (date_paiement)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table : utilisateurs
-- Gère les comptes internes autorisés à accéder à l'application.
-- Les mots de passe sont stockés sous forme de hash bcrypt (password_hash).
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
    id_utilisateur INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    login          VARCHAR(60) NOT NULL UNIQUE,
    mot_de_passe   VARCHAR(255) NOT NULL,
    role           VARCHAR(50) NOT NULL DEFAULT 'admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table : journal_activite
-- Trace en lecture seule des actions effectuées dans l'application.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS journal_activite (
    id_journal     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur INT UNSIGNED NULL,
    action         VARCHAR(40) NOT NULL,
    entite         VARCHAR(40) NOT NULL,
    id_entite      INT UNSIGNED NULL,
    details        VARCHAR(255) NOT NULL,
    adresse_ip     VARCHAR(45) NOT NULL,
    date_action    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_journal_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id_utilisateur)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_journal_date (date_action),
    INDEX idx_journal_action (action),
    INDEX idx_journal_entite (entite)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
