-- ============================================================================
-- TP DREAMWEAVER - IST Campus Gounghin (Licence 3 RIT, 2026-2027)
-- Script 02 : Insertion des données de test réalistes (contexte Burkina Faso)
-- ============================================================================

SET NAMES utf8mb4;

USE clinique_l3;

-- ----------------------------------------------------------------------------
-- 1. Compte administrateur unique de test
-- Identifiants de connexion :
--   Login : admin | Mot de passe : Admin@2026
-- ----------------------------------------------------------------------------
INSERT INTO utilisateurs (login, mot_de_passe, role) VALUES
('admin', '$2y$12$M7gWAsAi18LpEiQZeGCjsO3llZqo6dB3FaSwRbmkRXRYgFQRnxqoG', 'admin');

-- ----------------------------------------------------------------------------
-- 2. Patients (10 patients)
-- Remarque : le patient 10 (Ilboudo) n'a pas encore de consultation, ce qui
-- permet de tester la suppression d'un patient sans historique médical.
-- ----------------------------------------------------------------------------
INSERT INTO patients (nom, prenom, date_naissance, sexe, telephone, adresse) VALUES
('Ouédraogo', 'Rasmané',    '1985-04-12', 'M', '+226 70 12 34 56', 'Secteur 9, Gounghin, Ouagadougou'),
('Sawadogo',  'Aïssatou',   '1992-09-23', 'F', '+226 76 45 89 10', 'Secteur 15, Patte d''Oie, Ouagadougou'),
('Kaboré',    'Boukary',    '1978-11-05', 'M', '+226 78 23 67 41', 'Secteur 22, Tampouy, Ouagadougou'),
('Zongo',     'Mariam',     '1998-02-17', 'F', '+226 71 90 11 22', 'Ouaga 2000, Secteur 54, Ouagadougou'),
('Compaoré',  'Issa',       '1969-07-30', 'M', '+226 70 55 44 33', 'Secteur 17, Pissy, Ouagadougou'),
('Traoré',    'Fatimata',   '2001-05-14', 'F', '+226 75 61 72 83', 'Secteur 16, Cissin, Ouagadougou'),
('Tapsoba',   'Abdoulaye',  '1989-12-01', 'M', '+226 76 88 99 00', 'Secteur 30, Karpala, Ouagadougou'),
('Bationo',   'Clarisse',   '1995-03-28', 'F', '+226 78 34 12 98', 'Secteur 4, Dapoya, Ouagadougou'),
('Sankara',   'Moussa',     '2015-08-19', 'M', '+226 70 77 66 55', 'Secteur 29, Bogodogo, Ouagadougou'),
('Ilboudo',   'Salimata',   '1990-06-09', 'F', '+226 74 21 43 65', 'Secteur 25, Somgandé, Ouagadougou');

-- ----------------------------------------------------------------------------
-- 3. Médecins (5 médecins de spécialités variées)
-- ----------------------------------------------------------------------------
INSERT INTO medecins (nom, prenom, specialite, telephone) VALUES
('Nikiéma',    'Dr. Seydou',     'Médecine générale',       '+226 70 01 02 03'),
('Ouattara',   'Dr. Aminata',    'Pédiatrie',               '+226 76 11 22 33'),
('Yameogo',    'Dr. Théophile',  'Cardiologie',             '+226 78 44 55 66'),
('Kouanda',    'Dr. Nadine',     'Gynécologie-Obstétrique', '+226 70 77 88 99'),
('Bambara',    'Dr. Souleymane', 'Dermatologie',            '+226 75 12 23 34');

-- ----------------------------------------------------------------------------
-- 4. Consultations (20 consultations réparties sur la période récente)
-- Inclut des consultations du jour (CURDATE()) pour alimenter le tableau de bord.
-- ----------------------------------------------------------------------------
INSERT INTO consultations (id_patient, id_medecin, date_consultation, diagnostic, traitement, montant) VALUES
(1, 1, DATE_SUB(NOW(), INTERVAL 35 DAY), 'Accès palustre simple',                 'Artéméther-Luméfantrine 80/480mg, Paracétamol 1g',              15000.00),
(2, 4, DATE_SUB(NOW(), INTERVAL 32 DAY), 'Suivi prénatal 2e trimestre',           'Fer + Acide folique, échographie de contrôle',                  25000.00),
(3, 3, DATE_SUB(NOW(), INTERVAL 28 DAY), 'Hypertension artérielle modérée',       'Amlodipine 5mg/j, régime hyposodé',                             30000.00),
(4, 5, DATE_SUB(NOW(), INTERVAL 25 DAY), 'Dermatite allergique de contact',       'Corticoïde local, antihistaminique oral 7j',                    20000.00),
(5, 1, DATE_SUB(NOW(), INTERVAL 22 DAY), 'Gastro-entérite aiguë',                 'SRO, Zinc, Métronidazole 500mg',                                12500.00),
(6, 4, DATE_SUB(NOW(), INTERVAL 19 DAY), 'Infection urinaire basse',              'Fosfomycine-trométamol dose unique, hydratation',               18000.00),
(7, 1, DATE_SUB(NOW(), INTERVAL 16 DAY), 'Angine bactérienne aiguë',              'Amoxicilline 1g x2/j pendant 6 jours, antalgique',              15000.00),
(8, 5, DATE_SUB(NOW(), INTERVAL 14 DAY), 'Mycose cutanée superficielle',          'Éconazole crème 2 fois/j pendant 15 jours',                     17500.00),
(9, 2, DATE_SUB(NOW(), INTERVAL 12 DAY), 'Bronchiolite aiguë du nourrisson',      'Kinésithérapie respiratoire, sérum physiologique',              20000.00),
(1, 3, DATE_SUB(NOW(), INTERVAL 10 DAY), 'Contrôle tensionnel et bilan lipidique','Poursuite traitement, bilan sanguin complet',                   25000.00),
(2, 1, DATE_SUB(NOW(), INTERVAL 8 DAY),  'Céphalées de tension',                  'Paracétamol, repos, bilan ophtalmologique conseillé',           10000.00),
(3, 3, DATE_SUB(NOW(), INTERVAL 6 DAY),  'Suivi HTA - tension stabilisée',        'Renouvellement Amlodipine 5mg pour 1 mois',                     20000.00),
(4, 1, DATE_SUB(NOW(), INTERVAL 5 DAY),  'Syndrome grippal saisonnier',           'Vitamine C, Paracétamol, hydratation abondante',                10000.00),
(5, 3, DATE_SUB(NOW(), INTERVAL 4 DAY),  'Douleurs thoraciques atypiques',        'ECG de repos, bilan enzymatique cardiaque',                     35000.00),
(6, 4, DATE_SUB(NOW(), INTERVAL 3 DAY),  'Bilan gynécologique annuel',            'Frottis cervico-utérin, conseils préventifs',                   25000.00),
(7, 5, DATE_SUB(NOW(), INTERVAL 2 DAY),  'Urticaire aiguë alimentaire',           'Cétirizine 10mg/j pendant 10 jours, éviction allergène',        15000.00),
(8, 1, DATE_SUB(NOW(), INTERVAL 1 DAY),  'Anémie ferriprive légère',              'Supplémentation en fer pendant 2 mois, contrôle NFS',           18000.00),
(9, 2, CONCAT(CURDATE(), ' 08:30:00'),   'Fièvre et otite moyenne aiguë',         'Amoxicilline pédiatrique, Paracétamol sirop',                   15000.00),
(1, 1, CONCAT(CURDATE(), ' 10:15:00'),   'Contrôle post-traitement paludisme',    'Goutte épaisse négative, bonne récupération',                   10000.00),
(2, 4, CONCAT(CURDATE(), ' 11:45:00'),   'Échographie obstétricale de contrôle',  'Croissance fœtale normale, poursuite vitamines',                25000.00);

-- ----------------------------------------------------------------------------
-- 5. Paiements (variés : Payé intégralement, Partiel, Non payé)
-- Consultations 1..12 : Payées intégralement (certaines en 2 versements)
-- Consultations 13..16 : Paiements partiels
-- Consultations 17..20 : Non payées (aucun paiement enregistré)
-- ----------------------------------------------------------------------------
INSERT INTO paiements (id_consultation, montant_paye, date_paiement, mode_paiement) VALUES
(1,  15000.00, DATE_SUB(NOW(), INTERVAL 35 DAY), 'Espèces'),
(2,  25000.00, DATE_SUB(NOW(), INTERVAL 32 DAY), 'Orange Money'),
(3,  20000.00, DATE_SUB(NOW(), INTERVAL 28 DAY), 'Espèces'),
(3,  10000.00, DATE_SUB(NOW(), INTERVAL 25 DAY), 'Orange Money'),
(4,  20000.00, DATE_SUB(NOW(), INTERVAL 25 DAY), 'Espèces'),
(5,  12500.00, DATE_SUB(NOW(), INTERVAL 22 DAY), 'Espèces'),
(6,  18000.00, DATE_SUB(NOW(), INTERVAL 19 DAY), 'Orange Money'),
(7,  15000.00, DATE_SUB(NOW(), INTERVAL 16 DAY), 'Espèces'),
(8,  17500.00, DATE_SUB(NOW(), INTERVAL 14 DAY), 'Espèces'),
(9,  20000.00, DATE_SUB(NOW(), INTERVAL 12 DAY), 'Orange Money'),
(10, 15000.00, DATE_SUB(NOW(), INTERVAL 10 DAY), 'Espèces'),
(10, 10000.00, DATE_SUB(NOW(), INTERVAL 7 DAY),  'Espèces'),
(11, 10000.00, DATE_SUB(NOW(), INTERVAL 8 DAY),  'Espèces'),
(12, 20000.00, DATE_SUB(NOW(), INTERVAL 6 DAY),  'Orange Money'),
-- Paiements partiels
(13,  5000.00, DATE_SUB(NOW(), INTERVAL 5 DAY),  'Espèces'),
(14, 20000.00, DATE_SUB(NOW(), INTERVAL 4 DAY),  'Orange Money'),
(15, 15000.00, DATE_SUB(NOW(), INTERVAL 3 DAY),  'Espèces'),
(16, 10000.00, DATE_SUB(NOW(), INTERVAL 2 DAY),  'Espèces');

-- ----------------------------------------------------------------------------
-- 6. Journal d'activité (entrées de test)
-- ----------------------------------------------------------------------------
INSERT INTO journal_activite (id_utilisateur, action, entite, id_entite, details, adresse_ip, date_action) VALUES
(1, 'CONNEXION_REUSSIE', 'utilisateur', 1,    'Connexion de admin',                           '127.0.0.1', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'CREATION',          'patient',     10,   'Création du patient Ilboudo Salimata',         '127.0.0.1', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 'CREATION',          'consultation',20,   'Consultation #20 enregistrée (25 000 FCFA)',   '127.0.0.1', NOW());
