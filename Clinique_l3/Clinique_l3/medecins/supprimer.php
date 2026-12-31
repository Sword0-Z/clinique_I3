<?php
/**
 * Suppression d'un médecin (protégée par CSRF et règle métier ON DELETE RESTRICT).
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('medecins/index.php');
}

verifier_csrf();

$id = (int) ($_POST['id_medecin'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Identifiant de médecin invalide.');
    rediriger('medecins/index.php');
}

$pdo = getPDO();

// Règle métier : un médecin ayant des consultations ne peut pas être supprimé
$stmtCheck = $pdo->prepare('SELECT COUNT(*) FROM consultations WHERE id_medecin = :id');
$stmtCheck->execute([':id' => $id]);
$nbConsultations = (int) $stmtCheck->fetchColumn();

if ($nbConsultations > 0) {
    set_flash(
        'danger',
        'Impossible de supprimer ce médecin : il est associé à ' . $nbConsultations . ' consultation(s) enregistrée(s).'
    );
    rediriger('medecins/index.php');
}

try {
    $stmtDel = $pdo->prepare('DELETE FROM medecins WHERE id_medecin = :id');
    $stmtDel->execute([':id' => $id]);

    if ($stmtDel->rowCount() > 0) {
        enregistrer_journal('SUPPRESSION', 'medecin', $id, 'Suppression du médecin #' . $id);
        set_flash('success', 'Le médecin a été supprimé avec succès.');
    } else {
        set_flash('warning', 'Médecin introuvable.');
    }
} catch (PDOException $e) {
    set_flash('danger', 'Suppression impossible : ce médecin est lié à des consultations.');
}

rediriger('medecins/index.php');
