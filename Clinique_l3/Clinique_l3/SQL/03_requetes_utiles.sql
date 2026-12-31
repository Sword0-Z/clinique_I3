-- ============================================================================
-- TP DREAMWEAVER - IST Campus Gounghin (Licence 3 RIT, 2026-2027)
-- Script 03 : Requêtes SQL utiles (reporting, historiques, chiffre d'affaires)
-- ============================================================================

USE clinique_l3;

-- ----------------------------------------------------------------------------
-- 1. Chiffre d'affaires global sur une période donnée
-- Exemple : derniers 30 jours (remplacer les bornes selon la période souhaitée)
-- ----------------------------------------------------------------------------
SELECT
    COUNT(*)                         AS nombre_paiements,
    COALESCE(SUM(montant_paye), 0)   AS chiffre_affaires_total
FROM paiements
WHERE DATE(date_paiement) BETWEEN DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND CURDATE();

-- ----------------------------------------------------------------------------
-- 2. Chiffre d'affaires détaillé par mode de paiement sur une période
-- ----------------------------------------------------------------------------
SELECT
    mode_paiement,
    COUNT(*)                         AS nombre_paiements,
    COALESCE(SUM(montant_paye), 0)   AS total_par_mode
FROM paiements
WHERE DATE(date_paiement) BETWEEN DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND CURDATE()
GROUP BY mode_paiement
ORDER BY total_par_mode DESC;

-- ----------------------------------------------------------------------------
-- 3. Montants restants à payer et statut calculé pour chaque consultation
-- Statuts : 'Non payé', 'Partiel', 'Payé'
-- ----------------------------------------------------------------------------
SELECT
    c.id_consultation,
    c.date_consultation,
    CONCAT(p.nom, ' ', p.prenom)               AS patient,
    CONCAT(m.nom, ' ', m.prenom)               AS medecin,
    c.montant                                  AS montant_total,
    COALESCE(SUM(pa.montant_paye), 0.00)       AS montant_paye,
    (c.montant - COALESCE(SUM(pa.montant_paye), 0.00)) AS reste_a_payer,
    CASE
        WHEN COALESCE(SUM(pa.montant_paye), 0.00) = 0 THEN 'Non payé'
        WHEN COALESCE(SUM(pa.montant_paye), 0.00) < c.montant THEN 'Partiel'
        ELSE 'Payé'
    END AS statut_paiement
FROM consultations c
INNER JOIN patients p ON c.id_patient = p.id_patient
INNER JOIN medecins m ON c.id_medecin = m.id_medecin
LEFT JOIN paiements pa ON c.id_consultation = pa.id_consultation
GROUP BY
    c.id_consultation,
    c.date_consultation,
    p.nom,
    p.prenom,
    m.nom,
    m.prenom,
    c.montant
ORDER BY c.date_consultation DESC;

-- ----------------------------------------------------------------------------
-- 4. Historique médical complet d'un patient donné (ex. id_patient = 1)
-- ----------------------------------------------------------------------------
SELECT
    c.id_consultation,
    c.date_consultation,
    CONCAT(m.nom, ' ', m.prenom)               AS medecin,
    m.specialite,
    c.diagnostic,
    c.traitement,
    c.montant,
    COALESCE(SUM(pa.montant_paye), 0.00)       AS total_paye,
    CASE
        WHEN COALESCE(SUM(pa.montant_paye), 0.00) = 0 THEN 'Non payé'
        WHEN COALESCE(SUM(pa.montant_paye), 0.00) < c.montant THEN 'Partiel'
        ELSE 'Payé'
    END AS statut_paiement
FROM consultations c
INNER JOIN medecins m ON c.id_medecin = m.id_medecin
LEFT JOIN paiements pa ON c.id_consultation = pa.id_consultation
WHERE c.id_patient = 1
GROUP BY
    c.id_consultation,
    c.date_consultation,
    m.nom,
    m.prenom,
    m.specialite,
    c.diagnostic,
    c.traitement,
    c.montant
ORDER BY c.date_consultation DESC;

-- ----------------------------------------------------------------------------
-- 5. Historique des consultations d'un médecin donné (ex. id_medecin = 1)
-- ----------------------------------------------------------------------------
SELECT
    c.id_consultation,
    c.date_consultation,
    CONCAT(p.nom, ' ', p.prenom)               AS patient,
    p.telephone                                AS telephone_patient,
    c.diagnostic,
    c.traitement,
    c.montant,
    COALESCE(SUM(pa.montant_paye), 0.00)       AS total_paye
FROM consultations c
INNER JOIN patients p ON c.id_patient = p.id_patient
LEFT JOIN paiements pa ON c.id_consultation = pa.id_consultation
WHERE c.id_medecin = 1
GROUP BY
    c.id_consultation,
    c.date_consultation,
    p.nom,
    p.prenom,
    p.telephone,
    c.diagnostic,
    c.traitement,
    c.montant
ORDER BY c.date_consultation DESC;

-- ----------------------------------------------------------------------------
-- 6. Indicateurs du tableau de bord
-- ----------------------------------------------------------------------------
SELECT
    (SELECT COUNT(*) FROM patients) AS total_patients,
    (SELECT COUNT(*) FROM consultations WHERE DATE(date_consultation) = CURDATE()) AS consultations_du_jour,
    (SELECT COALESCE(SUM(montant_paye), 0.00)
     FROM paiements
     WHERE YEAR(date_paiement) = YEAR(CURDATE())
       AND MONTH(date_paiement) = MONTH(CURDATE())) AS ca_du_mois;
