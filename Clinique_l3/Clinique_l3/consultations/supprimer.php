<?php
/**
 * Suppression d'une consultation (POST + CSRF, bloquée si des paiements existent).
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('consultations/index.php');
}

verifier_csrf();

$id = (int) ($_POST['id_consultation'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Identifiant de consultation invalide.');
    rediriger('consultations/index.php');
}

$pdo = getPDO();

$stmtCheck = $pdo->prepare('SELECT COUNT(*) FROM paiements WHERE id_consultation = :id');
$stmtCheck->execute([':id' => $id]);
$nbPaiements = (int) $stmtCheck->fetchColumn();

if ($nbPaiements > 0) {
    set_flash(
        'danger',
        'Impossible de supprimer cette consultation : elle possède ' . $nbPaiements . ' paiement(s) enregistré(s).'
    );
    rediriger('consultations/index.php');
}

try {
    $stmtDel = $pdo->prepare('DELETE FROM consultations WHERE id_consultation = :id');
    $stmtDel->execute([':id' => $id]);
    if ($stmtDel->rowCount() > 0) {
        enregistrer_journal('SUPPRESSION', 'consultation', $id, 'Suppression de la consultation #' . $id);
        set_flash('success', 'La consultation #' . $id . ' a été supprimée.');
    } else {
        set_flash('warning', 'Consultation introuvable.');
    }
} catch (PDOException $e) {
    set_flash('danger', 'Suppression impossible : cette consultation est liée à d\'autres données.');
}

rediriger('consultations/index.php');
