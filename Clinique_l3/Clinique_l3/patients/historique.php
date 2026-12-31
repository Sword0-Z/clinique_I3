<?php
/**
 * Redirection de compatibilité vers le Dossier patient complet.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$id = (int) ($_GET['id'] ?? 0);
rediriger('patients/dossier.php?id=' . $id);
