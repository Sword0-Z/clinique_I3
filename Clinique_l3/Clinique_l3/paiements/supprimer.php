<?php
/**
 * Suppression d'un paiement (POST + CSRF).
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('paiements/index.php');
}

verifier_csrf();

$id = (int) ($_POST['id_paiement'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Identifiant de paiement invalide.');
    rediriger('paiements/index.php');
}

$pdo = getPDO();
$stmtDel = $pdo->prepare('DELETE FROM paiements WHERE id_paiement = :id');
$stmtDel->execute([':id' => $id]);

if ($stmtDel->rowCount() > 0) {
    enregistrer_journal('SUPPRESSION', 'paiement', $id, 'Suppression du paiement #' . $id);
    set_flash('success', 'Le paiement #' . $id . ' a été supprimé.');
} else {
    set_flash('warning', 'Paiement introuvable.');
}

rediriger('paiements/index.php');
