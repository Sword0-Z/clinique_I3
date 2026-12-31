<?php
/**
 * Suppression d'un patient (protégée par CSRF et règle métier ON DELETE RESTRICT).
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('patients/index.php');
}

verifier_csrf();

$id = (int) ($_POST['id_patient'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Identifiant de patient invalide.');
    rediriger('patients/index.php');
}

$pdo = getPDO();

// Vérifier la règle métier : un patient ayant des consultations ne peut pas être supprimé
$stmtCheck = $pdo->prepare('SELECT COUNT(*) FROM consultations WHERE id_patient = :id');
$stmtCheck->execute([':id' => $id]);
$nbConsultations = (int) $stmtCheck->fetchColumn();

if ($nbConsultations > 0) {
    set_flash(
        'danger',
        'Impossible de supprimer ce patient : il possède ' . $nbConsultations . ' consultation(s) enregistrée(s) dans son dossier médical.'
    );
    rediriger('patients/index.php');
}

try {
    $stmtDel = $pdo->prepare('DELETE FROM patients WHERE id_patient = :id');
    $stmtDel->execute([':id' => $id]);

    if ($stmtDel->rowCount() > 0) {
        enregistrer_journal('SUPPRESSION', 'patient', $id, 'Suppression du patient #' . $id);
        set_flash('success', 'Le patient a été supprimé avec succès.');
    } else {
        set_flash('warning', 'Patient introuvable.');
    }
} catch (PDOException $e) {
    set_flash('danger', 'Suppression impossible : ce patient est lié à d\'autres enregistrements.');
}

rediriger('patients/index.php');
