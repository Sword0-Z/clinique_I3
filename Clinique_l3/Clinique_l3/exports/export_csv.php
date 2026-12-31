<?php
/**
 * Export CSV compatible Excel français :
 * - Encodage UTF-8 avec BOM (\xEF\xBB\xBF)
 * - Séparateur point-virgule (;)
 * - Protection contre l'injection de formules (=, +, -, @, tab, CR)
 * - Journalisation automatique de chaque export
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

/**
 * Protège une cellule CSV contre l'injection de formules Excel.
 */
function proteger_csv_cellule(mixed $valeur): string
{
    $str = (string) $valeur;
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
        $str = "'" . $str;
    }
    return $str;
}

/**
 * Écrit une ligne CSV sécurisée sur le flux de sortie.
 */
function ecrire_ligne_csv($handle, array $champs): void
{
    $proteges = array_map('proteger_csv_cellule', $champs);
    fputcsv($handle, $proteges, ';');
}

$type = trim((string) ($_GET['type'] ?? ''));
if (!in_array($type, ['patients', 'consultations', 'paiements', 'ca'], true)) {
    http_response_code(400);
    set_flash('danger', 'Type d\'export CSV invalide.');
    rediriger('index.php');
}

$pdo = getPDO();
$nomFichier = 'export_' . $type . '_' . date('Y-m-d_H-i') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');

$out = fopen('php://output', 'w');
// BOM UTF-8 pour Excel français
fwrite($out, "\xEF\xBB\xBF");

if ($type === 'patients') {
    ecrire_ligne_csv($out, ['ID', 'Nom', 'Prénom', 'Date de naissance', 'Âge', 'Sexe', 'Téléphone', 'Adresse']);
    $rows = $pdo->query('SELECT id_patient, nom, prenom, date_naissance, sexe, telephone, adresse FROM patients ORDER BY nom, prenom')->fetchAll();
    foreach ($rows as $r) {
        ecrire_ligne_csv($out, [
            'PAT-' . str_pad((string) $r['id_patient'], 3, '0', STR_PAD_LEFT),
            $r['nom'],
            $r['prenom'],
            formater_date($r['date_naissance']),
            calculer_age($r['date_naissance']) ?? '',
            $r['sexe'],
            $r['telephone'],
            $r['adresse'],
        ]);
    }
    enregistrer_journal('EXPORT_CSV', 'patients', null, 'Export CSV de la liste des patients (' . count($rows) . ' lignes)');
} elseif ($type === 'consultations') {
    ecrire_ligne_csv($out, ['ID', 'Date & Heure', 'Patient', 'Médecin', 'Spécialité', 'Diagnostic', 'Traitement', 'Montant (FCFA)', 'Payé (FCFA)', 'Reste (FCFA)', 'Statut']);
    $rows = $pdo->query(
        'SELECT c.id_consultation, c.date_consultation, CONCAT(p.nom, " ", p.prenom) AS patient,
                CONCAT(m.nom, " ", m.prenom) AS medecin, m.specialite, c.diagnostic, c.traitement, c.montant,
                COALESCE(SUM(pa.montant_paye), 0) AS total_paye
         FROM consultations c
         INNER JOIN patients p ON c.id_patient = p.id_patient
         INNER JOIN medecins m ON c.id_medecin = m.id_medecin
         LEFT JOIN paiements pa ON c.id_consultation = pa.id_consultation
         GROUP BY c.id_consultation, c.date_consultation, p.nom, p.prenom, m.nom, m.prenom, m.specialite, c.diagnostic, c.traitement, c.montant
         ORDER BY c.date_consultation DESC'
    )->fetchAll();
    foreach ($rows as $r) {
        $montant = (float) $r['montant'];
        $paye = (float) $r['total_paye'];
        $reste = max(0.0, $montant - $paye);
        $st = statut_paiement($montant, $paye);
        ecrire_ligne_csv($out, [
            $r['id_consultation'],
            formater_date($r['date_consultation'], true),
            $r['patient'],
            $r['medecin'],
            $r['specialite'],
            $r['diagnostic'],
            $r['traitement'],
            number_format($montant, 2, ',', ''),
            number_format($paye, 2, ',', ''),
            number_format($reste, 2, ',', ''),
            $st['libelle'],
        ]);
    }
    enregistrer_journal('EXPORT_CSV', 'consultations', null, 'Export CSV des consultations (' . count($rows) . ' lignes)');
} elseif ($type === 'paiements') {
    $dateDebut = trim((string) ($_GET['date_debut'] ?? ''));
    $dateFin   = trim((string) ($_GET['date_fin'] ?? ''));
    $mode      = trim((string) ($_GET['mode'] ?? ''));

    $where = [];
    $params = [];
    if ($dateDebut !== '' && DateTime::createFromFormat('Y-m-d', $dateDebut)) {
        $where[] = 'DATE(pa.date_paiement) >= :debut';
        $params[':debut'] = $dateDebut;
    }
    if ($dateFin !== '' && DateTime::createFromFormat('Y-m-d', $dateFin)) {
        $where[] = 'DATE(pa.date_paiement) <= :fin';
        $params[':fin'] = $dateFin;
    }
    if (in_array($mode, ['Espèces', 'Orange Money'], true)) {
        $where[] = 'pa.mode_paiement = :mode';
        $params[':mode'] = $mode;
    }
    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare(
        "SELECT pa.id_paiement, pa.date_paiement, pa.id_consultation, CONCAT(p.nom, ' ', p.prenom) AS patient,
                CONCAT(m.nom, ' ', m.prenom) AS medecin, pa.mode_paiement, pa.montant_paye
         FROM paiements pa
         INNER JOIN consultations c ON pa.id_consultation = c.id_consultation
         INNER JOIN patients p ON c.id_patient = p.id_patient
         INNER JOIN medecins m ON c.id_medecin = m.id_medecin
         $sqlWhere
         ORDER BY pa.date_paiement DESC"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    ecrire_ligne_csv($out, ['ID Paiement', 'Date & Heure', 'Consultation', 'Patient', 'Médecin', 'Mode de paiement', 'Montant payé (FCFA)']);
    foreach ($rows as $r) {
        ecrire_ligne_csv($out, [
            $r['id_paiement'],
            formater_date($r['date_paiement'], true),
            '#' . $r['id_consultation'],
            $r['patient'],
            $r['medecin'],
            $r['mode_paiement'],
            number_format((float) $r['montant_paye'], 2, ',', ''),
        ]);
    }
    enregistrer_journal('EXPORT_CSV', 'paiements', null, 'Export CSV des paiements (' . count($rows) . ' lignes)');
} elseif ($type === 'ca') {
    $dateDebut = trim((string) ($_GET['date_debut'] ?? date('Y-m-01')));
    $dateFin   = trim((string) ($_GET['date_fin'] ?? date('Y-m-d')));

    $stmt = $pdo->prepare(
        'SELECT DATE(date_paiement) AS jour, mode_paiement, COUNT(*) AS nb, COALESCE(SUM(montant_paye), 0) AS total
         FROM paiements
         WHERE DATE(date_paiement) BETWEEN :debut AND :fin
         GROUP BY jour, mode_paiement
         ORDER BY jour DESC, mode_paiement ASC'
    );
    $stmt->execute([':debut' => $dateDebut, ':fin' => $dateFin]);
    $rows = $stmt->fetchAll();

    ecrire_ligne_csv($out, ['Date', 'Mode de paiement', 'Nombre de paiements', 'Chiffre d\'affaires (FCFA)']);
    $totalGeneral = 0.0;
    foreach ($rows as $r) {
        $totalGeneral += (float) $r['total'];
        ecrire_ligne_csv($out, [
            formater_date($r['jour']),
            $r['mode_paiement'],
            $r['nb'],
            number_format((float) $r['total'], 2, ',', ''),
        ]);
    }
    ecrire_ligne_csv($out, ['TOTAL PÉRIODE', formater_date($dateDebut) . ' au ' . formater_date($dateFin), '', number_format($totalGeneral, 2, ',', '')]);
    enregistrer_journal('EXPORT_CSV', 'chiffre_affaires', null, 'Export CSV CA du ' . $dateDebut . ' au ' . $dateFin);
}

fclose($out);
exit;
